import { test, expect } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, closeSync, openSync } from 'node:fs';
import path from 'node:path';

test.use({ baseURL: 'http://127.0.0.1:8033' });
let server;

test.beforeAll(async () => {
    test.setTimeout(120_000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, { recursive: true });
    const directory = path.join(mkdtempSync(path.join(testing, 'meal-settings-ui-')), 'storage/framework/testing');
    mkdirSync(directory, { recursive: true });
    const database = path.join(directory, 'purchase-browser.sqlite');
    closeSync(openSync(database, 'a'));
    const env = { ...process.env, APP_ENV: 'testing', APP_URL: 'http://127.0.0.1:8033', DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '', CACHE_STORE: 'array', SESSION_DRIVER: 'file', DEBUGBAR_ENABLED: 'false', TELESCOPE_ENABLED: 'false', NIGHTWATCH_ENABLED: 'false', APP_CONFIG_CACHE: path.join(directory, 'unused-config.php') };
    execFileSync('php', ['tests/Browser/support/purchase-fixture.php'], { env, stdio: 'pipe' });
    server = spawn('php', ['-S', '127.0.0.1:8033', path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: path.resolve('public'), env, stdio: 'pipe', windowsHide: true });
    let serverOutput = '';
    server.stdout.on('data', data => { serverOutput += data; });
    server.stderr.on('data', data => { serverOutput += data; });
    for (let attempt = 0; attempt < 60; attempt++) {
        try { if ((await fetch('http://127.0.0.1:8033/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error('Isolated invoice server did not start: ' + serverOutput);
});

test.afterAll(() => { server?.kill(); });


for (const width of [390, 1440]) {
    test('uses compact management rows and standard actions in meal settings at ' + width + 'px', async ({ page }) => {
        test.setTimeout(120_000);
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/login');
        await page.locator('input[type=email]').fill('purchase-browser@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.includes('/login'));
        await page.goto('/meals/settings');
        const catalog = page.locator('#meal-settings-catalog');
        const row = catalog.getByRole('row').filter({ hasText: 'Tienda de prueba' });
        await expect(row).toBeVisible();
        await expect(row.locator('.md-table__meta')).toBeVisible();
        const geometry = await row.evaluate(el => {
            const title = el.querySelector('.md-table__title');
            const supporting = el.querySelector('.md-table__meta');
            const rect = document.createRange();
            rect.setStart(title.firstChild, 0);
            rect.setEnd(title.firstChild, title.firstChild.length);
            return { height: el.getBoundingClientRect().height, gap: supporting.getBoundingClientRect().top - rect.getBoundingClientRect().bottom };
        });
        expect(geometry.height).toBeLessThan(72);
        expect(geometry.gap).toBeLessThan(12);
        await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy();
        const more = row.getByRole('button', { name: 'Acciones de Tienda de prueba' });
        const main = row.getByRole('button', { name: 'Editar', exact: true });
        if (width === 390) {
            await expect(main).not.toBeVisible();
            await more.click();
            await row.getByRole('menuitem', { name: 'Editar', exact: true }).click();
        } else {
            await expect(more).toBeVisible();
            await main.click();
        }
        const edit = page.getByRole('dialog', { name: 'Editar tienda' });
        await expect(edit.getByLabel('Nombre')).toHaveValue('Tienda de prueba');
        await expect(edit.getByLabel('País')).toHaveValue('CO');
        await expect(edit.getByLabel('Logo')).toBeVisible();
        await expect(page.getByRole('navigation', { name: 'Vistas del módulo' }).getByRole('link', { name: 'Ajustes', exact: true })).toHaveAttribute('aria-current', 'page');
        await edit.getByRole('button', { name: 'Cancelar' }).click();
        await expect(edit).not.toBeVisible();
        await page.screenshot({ path: 'storage/framework/testing/purchase-previews/meal-settings-' + width + '.png', fullPage: true });
    });
}
