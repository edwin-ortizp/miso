import { test, expect } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, closeSync, openSync } from 'node:fs';
import path from 'node:path';

const address = '127.0.0.1:' + (process.env.MISO_INVENTORY_TEST_PORT ?? '8037');
const host = 'http://' + address;
test.use({ baseURL: host });

let server;
let env;

test.beforeAll(async () => {
    test.setTimeout(120_000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, { recursive: true });
    const directory = path.join(mkdtempSync(path.join(testing, 'inventory-registry-')), 'storage/framework/testing');
    mkdirSync(directory, { recursive: true });
    const database = path.join(directory, 'purchase-browser.sqlite');
    closeSync(openSync(database, 'a'));
    env = { ...process.env, APP_ENV: 'testing', APP_URL: host, DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '', CACHE_STORE: 'array', SESSION_DRIVER: 'file', DEBUGBAR_ENABLED: 'false', TELESCOPE_ENABLED: 'false', NIGHTWATCH_ENABLED: 'false', APP_CONFIG_CACHE: path.join(directory, 'unused-config.php') };
    execFileSync('php', ['tests/Browser/support/purchase-fixture.php'], { env, stdio: 'pipe' });
    server = spawn('php', ['-S', address, path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: path.resolve('public'), env, stdio: 'pipe', windowsHide: true });
    let log = '';
    server.stdout.on('data', data => { log += data; });
    server.stderr.on('data', data => { log += data; });
    for (let attempt = 0; attempt < 60; attempt++) {
        if (server.exitCode !== null) throw new Error('Inventory fixture stopped: ' + log);
        try { if ((await fetch(host + '/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error('Isolated inventory server did not start: ' + log);
});

test.afterAll(() => { server?.kill(); });

for (const width of [390, 1440]) {
    test('inventory registry follows the document action patterns at ' + width + 'px', async ({ page, context }) => {
        test.setTimeout(60_000);
        page.setDefaultTimeout(10_000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await context.grantPermissions(['clipboard-read', 'clipboard-write']);
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/login');
        await page.locator('input[type=email]').fill('purchase-browser@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.endsWith('/login'));

        const state = JSON.parse(execFileSync('php', ['tests/Browser/support/purchase-fixture.php', '--history-state'], { env, encoding: 'utf8' }));
        const listing = '/meals/inventory?itemId=' + state.product + '&q=KARDEX-32';
        const registry = page.locator('#inventory-documents');
        const headerMenu = registry.getByRole('button', { name: 'Más acciones de movimientos de inventario', exact: true });
        const previews = 'storage/framework/testing/purchase-previews/';
        for (const [label, pathName] of [
            ['Nueva compra', '/meals/purchases/new'],
            ['Conteo físico', '/meals/inventory/new/count'],
            ['Ajuste de inventario', '/meals/inventory/new/adjustment'],
        ]) {
            await page.goto(listing);
            await headerMenu.click();
            const action = registry.getByRole('menuitem', { name: label, exact: true });
            await expect(action).toBeVisible();
            if (label === 'Nueva compra') {
                await expect(action.locator('..')).toHaveCSS('opacity', '1');
                await page.screenshot({path: previews + 'inventario-menu-' + width + '.png'});
            }
            await action.click();
            await page.waitForURL(url => url.pathname === pathName);
            if (pathName.includes('/inventory/')) {
                const back = page.getByRole('link', { name: /Volver/ }).first();
                const href = new URL(await back.getAttribute('href'));
                expect(href.searchParams.get('q')).toBe('KARDEX-32');
                expect(href.searchParams.get('itemId')).toBe(state.product);
            }
        }

        await page.goto(listing);
        const fabActions = page.getByRole('button', { name: width < 768 ? 'Registrar conteo' : 'Más acciones de creación', exact: true });
        await fabActions.click();
        await expect(page.getByRole('menuitem', { name: 'Nueva compra', exact: true })).toBeVisible();
        await fabActions.click();
        const activeTab = page.getByRole('link', { name: 'Movimientos de inventario', exact: true }).filter({ visible: true });
        const search = registry.getByRole('searchbox', { name: 'Buscar referencia o ingrediente' });
        if (width < 768) await registry.getByRole('button', { name: 'Buscar referencia o ingrediente', exact: true }).click();
        await search.fill('NO-ENCONTRADO');
        await expect(registry).toContainText('Sin resultados para estos filtros');
        await expect(activeTab).toHaveAttribute('aria-current', 'page');
        await search.fill('KARDEX-32');
        const row = registry.locator('tbody tr');
        await expect(row).toHaveCount(1);
        await expect(row).not.toContainText(state.id);
        if (width < 768) await page.keyboard.press('Escape');
        await page.goto(listing);
        const identity = row.getByRole('link', { name: 'Compra · KARDEX-32', exact: true });
        await expect(identity).toBeVisible();
        await expect(identity).toHaveAttribute('href', new RegExp('/meals/inventory/' + state.id));
        const desktopPrimary = row.getByRole('link', { name: 'Abrir', exact: true });
        if (width < 768) await expect(desktopPrimary).toBeHidden();
        else await expect(desktopPrimary).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        await page.screenshot({path: previews + 'inventario-registro-' + width + '.png'});
        const rowMenu = row.getByRole('button', { name: 'Más acciones de Compra · KARDEX-32', exact: true });
        await rowMenu.click();
        if (width < 768) await expect(row.getByRole('menuitem', { name: 'Abrir', exact: true })).toBeVisible();
        await row.getByRole('menuitem', { name: 'Copiar enlace', exact: true }).click();
        await expect(registry.getByText('Enlace copiado')).toBeVisible();
        expect(await page.evaluate(() => navigator.clipboard.readText())).toBe(host + '/meals/inventory/' + state.id);
        if (width < 768) {
            await rowMenu.click();
            await row.getByRole('menuitem', { name: 'Abrir', exact: true }).click();
        } else {
            await desktopPrimary.click();
        }
        await page.waitForURL(url => url.pathname === '/meals/inventory/' + state.id);
        await page.getByRole('link', { name: 'Volver al registro', exact: true }).click();
        await page.waitForURL(url => url.pathname === '/meals/inventory' && url.searchParams.get('q') === 'KARDEX-32');
        await expect(identity).toBeVisible();
        expect(errors).toEqual([]);
    });
}
