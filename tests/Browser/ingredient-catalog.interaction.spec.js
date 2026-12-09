import { test, expect } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, closeSync, openSync } from 'node:fs';
import path from 'node:path';

const fixturePort = Number(process.env.INGREDIENT_BROWSER_PORT || 8036);
const fixtureUrl = 'http://127.0.0.1:' + fixturePort;
test.use({ baseURL: fixtureUrl, serviceWorkers: 'block' });
let server;

test.beforeAll(async () => {
    test.setTimeout(120_000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, { recursive: true });
    const directory = path.join(mkdtempSync(path.join(testing, 'ingredient-catalog-')), 'storage/framework/testing');
    mkdirSync(directory, { recursive: true });
    const database = path.join(directory, 'purchase-browser.sqlite');
    closeSync(openSync(database, 'a'));
    const env = { ...process.env, APP_ENV: 'testing', APP_URL: fixtureUrl, DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '', CACHE_STORE: 'array', SESSION_DRIVER: 'file', DEBUGBAR_ENABLED: 'false', TELESCOPE_ENABLED: 'false', NIGHTWATCH_ENABLED: 'false', APP_CONFIG_CACHE: path.join(directory, 'unused-config.php') };
    execFileSync('php', ['tests/Browser/support/purchase-fixture.php', '--ingredient-show'], { env, stdio: 'pipe' });
    server = spawn('php', ['-S', '127.0.0.1:' + fixturePort, path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: path.resolve('public'), env, stdio: 'pipe', windowsHide: true });
    let serverOutput = '';
    server.stdout.on('data', data => { serverOutput += data; });
    server.stderr.on('data', data => { serverOutput += data; });
    for (let attempt = 0; attempt < 60; attempt++) {
        try { if ((await fetch(fixtureUrl + '/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error('Isolated invoice server did not start: ' + serverOutput);
});

test.afterAll(() => { server?.kill(); });
for (const width of [390, 768, 1440]) {
    if (width !== 768) test('ingredient management uses existing controls at ' + width + 'px', async ({page}) => {
        test.setTimeout(120_000);
        await page.setViewportSize({width, height: 940});
        await page.goto('/login');
        await page.locator('input[type=email]').fill('purchase-browser@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.includes('/login'));
        await page.goto('/meals/ingredients');
        const catalog = page.locator('#meal-ingredients');
        const tab = page.getByRole('link', {name: 'Ingredientes', exact: true}).first();
        await expect(tab).toHaveAttribute('aria-current', 'page');
        const isRevealed = () => tab.evaluate(el => {
            const track = el.parentElement.getBoundingClientRect();
            const tab = el.getBoundingClientRect();
            return tab.left >= track.left - 1 && tab.right <= track.right + 1;
        });
        await expect.poll(isRevealed).toBe(true);
        if (width === 390) {
            const track = tab.locator('..');
            await track.evaluate(el => { el.scrollLeft = 0; });
            await expect.poll(() => track.evaluate(el => {
                const first = el.firstElementChild.getBoundingClientRect();
                return first.left >= el.getBoundingClientRect().left - 1;
            })).toBe(true);
            await track.evaluate(el => { el.scrollLeft = el.scrollWidth; });
            await expect.poll(() => track.evaluate(el => {
                const last = el.lastElementChild.getBoundingClientRect();
                return last.right <= el.getBoundingClientRect().right + 1;
            })).toBe(true);
            await page.reload();
            await expect.poll(isRevealed).toBe(true);
        }
        await expect(page.locator('.md-module-shell [data-region=actions]')).toHaveCount(0);
        const search = catalog.locator('#meal-ingredients-search');
        if (width === 390 && !await search.isVisible()) {
            await catalog.getByRole('button', {name: 'Buscar ingredientes', exact: true}).click();
        }
        await search.fill('No existe ingrediente zxq');
        await expect(catalog.locator('[data-state=filtered-empty]')).toContainText('No se encontraron ingredientes');
        await search.fill('Pan de prueba');
        await expect(catalog).toContainText('Pan de prueba');
        await expect(catalog).not.toContainText('Kardex producto 01');
        await expect(tab).toHaveAttribute('aria-current', 'page');
        if (width === 390) await catalog.getByRole('button', {name:'Cerrar búsqueda'}).click();
        await catalog.getByRole('button', {name: 'Más acciones de catálogo de ingredientes'}).click();
        await expect(catalog.getByRole('menuitem', {name: 'Tiendas', exact: true})).toHaveCount(0);
        await catalog.getByRole('menuitem', {name: 'Agregar varios', exact: true}).click();
        const assistant = page.getByRole('dialog', {name: 'Agregar ingredientes en bloque'});
        await expect(assistant).toBeVisible({timeout: 10_000});
        await assistant.getByRole('button', {name: 'Cerrar', exact: true}).click();
        await expect(assistant).not.toBeVisible();
        await page.getByRole('button', {name: width === 390 ? 'Agregar ingrediente' : 'Más acciones de creación', exact: true}).click();
        await page.getByRole('menuitem', {name: 'Agregar varios', exact: true}).click();
        await expect(assistant).toBeVisible({timeout: 10_000});
        await assistant.getByRole('button', {name: 'Cerrar', exact: true}).click();
        await expect(assistant).not.toBeVisible();
        await catalog.getByRole('button', {name: 'Más acciones de Pan de prueba'}).click();
        await expect(catalog.getByRole('menuitem', {name: 'Ver Kardex'})).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(catalog.getByRole('menuitem', {name: 'Ver Kardex'})).not.toBeVisible();
        await page.screenshot({path: 'storage/framework/testing/purchase-previews/ingredient-catalog-' + width + '.png', fullPage:true});
    });

    test('ficha 360 conserva navegación y filtros a ' + width + 'px', async ({page}) => {
        test.setTimeout(60_000);
        await page.setViewportSize({width, height: 940});
        await page.goto('/login');
        await page.locator('input[type=email]').fill('purchase-browser@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.includes('/login'));
        await page.goto('/meals/ingredients?q=Pan');
        const catalog = page.locator('#meal-ingredients');
        for (const label of ['En stock', 'Sin stock', 'Por agotarse']) {
            const badge = catalog.getByRole('cell', {name: label, exact: true}).locator('.ingredient-stock-status').first();
            await expect(badge).toBeVisible();
            await expect(badge).toHaveCSS('white-space', 'nowrap');
            await expect(badge).toHaveCSS('justify-content', 'center');
            const lines = await badge.evaluate(el => {
                const range = document.createRange();
                const text = [...el.childNodes].find(n => n.nodeType === Node.TEXT_NODE && n.textContent.trim());
                const start = text.textContent.search(/\S/);
                range.setStart(text, start);
                range.setEnd(text, text.textContent.trimEnd().length);
                return new Set([...range.getClientRects()].map(rect => Math.round(rect.top))).size;
            });
            expect(lines).toBe(1);
        }
        const detailLink = catalog.getByRole('link', {name: 'Pan de prueba', exact: true});
        await expect(detailLink).toHaveCSS('text-decoration-line', 'none');
        if (width === 1440) {
            await detailLink.hover();
            await expect(detailLink).toHaveCSS('text-decoration-line', 'underline');
        }
        expect(await detailLink.evaluate(el => getComputedStyle(el).color))
            .not.toBe(await detailLink.evaluate(el => getComputedStyle(el.closest('td')).color));
        await detailLink.click();
        await expect(page.getByRole('link', {name: 'Precios y tiendas'})).toHaveAttribute('aria-current', 'page');
        await expect(page.locator('#meal-compare')).toBeVisible();
        await expect(page.locator('.md-module-primary h2').filter({hasText: /^Pan de prueba$/})).toHaveCount(0);
        await expect(page.locator('.md-module-primary details')).toHaveCount(0);
        await expect(page.locator('#meal-compare')).toContainText('$13.600');
        await expect(page.locator('#meal-compare')).toContainText('Falta contenido');
        await expect(page.locator('#ingredient-price-history')).toContainText('$12.300');
        await expect(page.locator('#ingredient-price-history')).not.toContainText('$13.600');
        const best = page.locator('#meal-compare .ingredient-unit-price--best');
        await expect(best).toContainText('$400');
        await expect(best).toContainText('Menor registrado');
        const bestRow = best.locator('xpath=ancestor::tr');
        const editPrice = bestRow.getByRole('button', {name: 'Editar precio', exact: true});
        if (width === 1440) {
            await expect(editPrice).toBeVisible();
            const newPrice = page.locator('#meal-compare .ingredient-price-action').filter({hasText: 'Nuevo precio'}).first();
            const editBox = await editPrice.boundingBox();
            const newBox = await newPrice.boundingBox();
            expect(editBox.height).toBe(newBox.height);
            await editPrice.click();
        } else {
            const more = bestRow.getByRole('button', {name: /Más acciones del precio/});
            if (await editPrice.isVisible()) await editPrice.click();
            else {
                await more.click();
                await bestRow.getByRole('menuitem', {name: 'Editar precio', exact: true}).click();
            }
        }
        const priceEditor = page.getByRole('dialog', {name: 'Editar ingrediente'});
        await expect(priceEditor.getByRole('button', {name: 'Precios por tienda', exact: true})).toHaveAttribute('aria-current', 'true');
        const selectedPrice = priceEditor.locator('.ingredient-row--price-target').getByRole('textbox', {name: 'Precio', exact: true});
        await expect(selectedPrice).toHaveValue(/(?:2[.]?000)/);
        await priceEditor.getByRole('button', {name: 'Cerrar', exact: true}).click();
        await expect(priceEditor).toBeHidden();
        await page.screenshot({path: 'storage/framework/testing/purchase-previews/ingredient-prices-' + width + '.png', fullPage:true});
        await expect(page.getByRole('button', {name: 'Editar', exact: true})).toHaveClass(/md-btn--rectangle/);
        await expect(page.getByRole('button', {name: 'Editar', exact: true})).toHaveClass(/md-btn--module-accent/);
        await expect(page.getByRole('region', {name: 'Resumen del ingrediente'})).toContainText('Stock actual');
        const editRadius = await page.getByRole('button', {name: 'Editar', exact: true}).evaluate(el => parseFloat(getComputedStyle(el).borderTopLeftRadius));
        expect(editRadius).toBeLessThan(12);
        await page.getByRole('button', {name: 'Editar', exact: true}).click();
        const editor = page.getByRole('dialog', {name: 'Editar ingrediente'});
        await expect(editor).toBeVisible();
        const imagePath = '/images/market/productos/d1-mermelada-frutos-rojos-ainoa-300-g-plu-12007613.webp';
        const imageField = editor.getByRole('textbox', {name: 'Enlace de la foto', exact: true});
        await imageField.fill(imagePath);
        await imageField.press('Tab');
        const preview = editor.getByRole('img', {name: 'Vista previa de la foto'});
        await expect.poll(() => preview.evaluate(el => el.naturalWidth)).toBe(480);
        await page.screenshot({path: 'storage/framework/testing/purchase-previews/ingredient-photo-editor-' + width + '.png'});
        await editor.getByRole('button', {name: 'Actualizar', exact: true}).click();
        await expect(editor).toBeHidden();
        await page.reload();
        const savedPhoto = page.getByRole('region', {name: 'Resumen del ingrediente'}).locator('img');
        await expect(savedPhoto).toHaveAttribute('src', new RegExp(imagePath));
        await expect.poll(() => savedPhoto.evaluate(el => el.naturalWidth)).toBe(480);
        await expect(editor).not.toBeVisible();
        await page.getByRole('link', {name: 'Movimientos', exact: true}).click();
        await expect(page.locator('#inventory-history [data-state=empty]')).toContainText('Aún no se ha registrado el saldo de apertura.');
        await expect(page.locator('#inventory-history .md-mcard__foot')).toHaveCount(0);
        await expect(page.getByRole('heading', {name:'Cobertura del historial'})).toHaveCount(0);
        await page.screenshot({path: 'storage/framework/testing/purchase-previews/ingredient-movements-' + width + '.png', fullPage:true});
        await page.getByRole('link', {name: 'Recetas y comidas', exact: true}).click();
        await expect(page.locator('#ingredient-usage')).toBeVisible();
        await expect.poll(() => page.getByRole('link', {name: 'Recetas y comidas', exact: true}).evaluate(el => {
            const tab = el.getBoundingClientRect();
            const track = el.parentElement.getBoundingClientRect();
            return tab.left >= track.left - 1 && tab.right <= track.right + 1;
        })).toBe(true);
        await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        await page.screenshot({path: 'storage/framework/testing/purchase-previews/ingredient-360-' + width + '.png', fullPage:true});
        await page.getByRole('link', {name: 'Volver a ingredientes', exact: true}).click();
        await expect(page).toHaveURL(/[?&]q=Pan(?:&|$)/);
        await expect(catalog.getByRole('link', {name: 'Pan de prueba', exact: true})).toBeVisible();
    });
}