import { test, expect } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, closeSync, openSync } from 'node:fs';
import path from 'node:path';

const origin = 'http://127.0.0.1:8035';
test.use({ baseURL: origin });
test.describe.configure({ mode: 'serial' });
let server;

test.beforeAll(async () => {
    test.setTimeout(120_000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, { recursive: true });
    const directory = path.join(mkdtempSync(path.join(testing, 'purchase-history-ui-')), 'storage/framework/testing');
    mkdirSync(directory, { recursive: true });
    const database = path.join(directory, 'purchase-browser.sqlite');
    closeSync(openSync(database, 'a'));
    const env = {
        ...process.env, APP_ENV: 'testing', APP_URL: origin, DB_CONNECTION: 'sqlite',
        DB_DATABASE: database, DB_URL: '', CACHE_STORE: 'array', SESSION_DRIVER: 'file',
        DEBUGBAR_ENABLED: 'false', TELESCOPE_ENABLED: 'false', NIGHTWATCH_ENABLED: 'false',
        APP_CONFIG_CACHE: path.join(directory, 'unused-config.php'),
    };
    execFileSync('php', ['tests/Browser/support/purchase-history-fixture.php'], { env, stdio: 'pipe' });
    server = spawn('php', ['-S', '127.0.0.1:8035', path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: path.resolve('public'), env, stdio: 'pipe', windowsHide: true });
    let serverOutput = '';
    server.stdout.on('data', data => { serverOutput += data; });
    server.stderr.on('data', data => { serverOutput += data; });
    for (let i = 0; i < 60; i++) {
        try { if ((await fetch(origin + '/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error('Isolated history server did not start: ' + serverOutput);
});

test.afterAll(() => { server?.kill(); });

for (const width of [390, 1440]) {
    test('history row actions and navigation preserve filters at ' + width + 'px', async ({ page, context }, testInfo) => {
        test.setTimeout(120_000);
        await context.grantPermissions(['clipboard-read', 'clipboard-write']);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/login');
        await page.locator('input[type=email]').fill('purchase-browser@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.includes('/login'));
        await page.goto('/meals/purchases?q=FOLIO&from=2026-11-01&per_page=10');
        const history = page.locator('#purchase-history');
        const confirmed = history.getByRole('row').filter({ hasText: 'FOLIO-CONFIRMADA' });
        const draft = history.getByRole('row').filter({ hasText: 'FOLIO-BORRADOR' });
        const assertHistory = async () => {
            await expect(confirmed).toContainText('Confirmada');
            await expect(confirmed).toContainText('6.750,00');
            await expect(draft).toContainText('Borrador');
            expect(await history.locator('.md-mcard__body').evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true);
            await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(0);
            expect(new URL(page.url()).searchParams.get('q')).toBe('FOLIO');
            expect(new URL(page.url()).searchParams.get('from')).toBe('2026-11-01');
            expect(new URL(page.url()).searchParams.get('per_page')).toBe('10');
        };
        await assertHistory();
        const detailLink = confirmed.locator('a.miso-entity-link');
        await expect(detailLink).toBeVisible();
        const style = await detailLink.evaluate(el => [getComputedStyle(el).color, getComputedStyle(el).textDecorationLine]);
        expect(style[0]).not.toBe(await confirmed.locator('.md-table__title').evaluate(el => getComputedStyle(el).color));
        expect(style[1]).toBe('none');
        const activeTab = page.locator('.md-module-tabs__track a[href$=\"/meals/purchases\"]');
        await expect(activeTab).toHaveAttribute('aria-current', 'page');
        const search = history.getByRole('searchbox', { name: 'Buscar compras' });
        if (width === 390) await history.getByRole('button', { name: 'Buscar compras', exact: true }).click();
        await search.fill('FOLIO-CONFIRMADA');
        await expect(draft).toHaveCount(0);
        await expect(activeTab).toHaveAttribute('aria-current', 'page');
        await search.fill('FOLIO');
        await expect(draft).toBeVisible();
        if (width === 390) await history.getByRole('button', { name: 'Cerrar búsqueda' }).click();
        const trigger = confirmed.getByRole('button', { name: /Más acciones.*FOLIO-CONFIRMADA/ });
        const open = confirmed.getByRole('link', { name: 'Abrir', exact: true });
        if (width === 390) await expect(open).toHaveCount(0);
        else await expect(open).toBeVisible();
        await trigger.click();
        await expect(confirmed.getByRole('menuitem', { name: 'Editar borrador' })).toHaveCount(0);
        await expect(confirmed.getByRole('menuitem', { name: 'Anular compra' })).toHaveCount(0);
        await page.screenshot({ path: 'storage/framework/testing/purchase-previews/purchase-history-' + width + '.png' });
        await confirmed.getByRole('menuitem', { name: 'Copiar referencia' }).click();
        await expect(history.getByRole('status')).toContainText('Copiado al portapapeles');
        expect(await page.evaluate(() => navigator.clipboard.readText())).toBe('FOLIO-CONFIRMADA');
        if (width === 390) {
            await trigger.click();
            await confirmed.getByRole('menuitem', { name: 'Abrir', exact: true }).click();
        } else await open.click();
        const header = page.locator('.md-document-header');
        await expect(header.getByRole('heading', { name: /^Compra/ })).toBeVisible();
        await expect(header.getByRole('navigation', { name: 'Ruta del documento' })).toBeVisible();
        await expect(header.getByText('Confirmada', { exact: true })).toBeVisible();
        await expect(header.getByText('Anular compra', { exact: true })).toBeHidden();
        await page.evaluate(() => navigator.clipboard.writeText(''));
        const more = header.getByRole('button', { name: 'Más acciones de la compra' });
        await more.click();
        await header.getByRole('menuitem', { name: 'Copiar referencia' }).click();
        expect(await page.evaluate(() => navigator.clipboard.readText())).toBe('FOLIO-CONFIRMADA');
        await more.click();
        const destructive = header.getByRole('menuitem', { name: 'Anular compra' });
        await expect(destructive).toHaveCSS('border-top-width', '1px');
        await expect(destructive).toHaveCSS('border-top-style', 'solid');
        await header.screenshot({ path: testInfo.outputPath('cabecera-con-menu-' + width + '.png') });
        await destructive.click();
        const confirmation = page.getByRole('dialog', { name: 'Anular compra' });
        await expect(confirmation).toBeVisible();
        await confirmation.getByRole('button', { name: 'Cancelar' }).click();
        await expect(confirmation).toBeHidden();
        await header.screenshot({ path: testInfo.outputPath('cabecera-compra-' + width + '.png') });
        const back = page.getByRole('link', { name: 'Volver al historial de compras' });
        await expect(page.locator('.purchase-document')).toBeVisible();
        await expect(back).toBeVisible();
        await back.click();
        await page.waitForURL(url => url.pathname === '/meals/purchases');
        await assertHistory();
        await draft.getByRole('button', { name: /Más acciones.*FOLIO-BORRADOR/ }).click();
        await draft.getByRole('menuitem', { name: 'Editar borrador' }).click();
        await page.waitForURL(/\/meals\/purchases\/[^/]+\/edit/);
        await page.getByRole('button', { name: 'Guardar borrador', exact: true }).click();
        await expect(back).toBeVisible();
        await back.click();
        await page.waitForURL(url => url.pathname === '/meals/purchases');
        await assertHistory();
        expect(errors).toEqual([]);
    });
}

