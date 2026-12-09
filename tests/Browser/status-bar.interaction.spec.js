import { test, expect } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import { mkdtempSync, mkdirSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';

// Dedicated database and server: do not read or write the app's usual inventory.
const url = 'http://127.0.0.1:8029';
let server;
test.use({ baseURL: url });
test.beforeAll(async () => {
    test.setTimeout(120_000);
    const fixture = mkdtempSync(path.join(tmpdir(), 'miso-status-'));
    const directory = path.join(fixture, 'storage', 'framework', 'testing');
    mkdirSync(directory, { recursive: true });
    const database = path.join(directory, 'purchase-browser.sqlite');
    writeFileSync(database, '');
    const env = { ...process.env, APP_ENV: 'testing', APP_URL: url, DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '', CACHE_STORE: 'array', SESSION_DRIVER: 'file', DEBUGBAR_ENABLED: 'false', TELESCOPE_ENABLED: 'false', APP_CONFIG_CACHE: path.join(directory, 'unused-config.php') };
    execFileSync('php', ['tests/Browser/support/purchase-fixture.php'], { env, stdio: 'pipe' });
    server = spawn('php', ['-S', '127.0.0.1:8029', path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: path.resolve('public'), env, stdio: 'ignore', windowsHide: true });
    for (let attempt = 0; attempt < 60; attempt++) {
        try { if ((await fetch(url + '/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error('The isolated status bar server did not start');
});
test.afterAll(() => { server?.kill(); });

test('status bar stays at the viewport edge in a short purchase and with taxes open', async ({page}) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.setViewportSize({width: 1791, height: 883});
    await page.goto('/login');
    await page.getByLabel('Correo electrónico').fill('purchase-browser@example.test');
    await page.locator('#login-pw').fill('browser-test-password');
    await page.locator('[data-login-submit]').click();
    await page.waitForURL(url => !url.pathname.includes('/login'));
    await page.goto('/meals/purchases/new');
    const bar = page.getByLabel('Barra de estado', {exact: true});
    const bottomGap = () => bar.evaluate(el => Math.abs(innerHeight - el.getBoundingClientRect().bottom));
    const sidebarGap = () => bar.evaluate(el => Math.abs(document.querySelector('.lt-frame__body').getBoundingClientRect().left - el.getBoundingClientRect().left));
    await expect(bar).toBeVisible();
    await expect.poll(bottomGap, {message: 'La barra toca el borde inferior incluso con contenido corto'}).toBeLessThanOrEqual(1);
    await expect.poll(sidebarGap).toBeLessThanOrEqual(1);
    const invoice = page.locator('.purchase-invoice');
    await invoice.getByRole('combobox', {name: 'Proveedor', exact: true}).click();
    await page.getByRole('option', {name: 'Tienda de prueba', exact: true}).click();
    await invoice.getByRole('button', {name: 'Agregar producto', exact: true}).click();
    await page.getByRole('option', {name: 'Pan de prueba', exact: true}).click();
    const taxes = invoice.locator('.purchase-line__taxes-toggle').first();
    await taxes.click();
    const panel = page.locator('.purchase-taxes:visible');
    await expect(panel).toBeVisible();
    await expect.poll(bottomGap).toBeLessThanOrEqual(1);
    const disjoint = () => panel.evaluate(el => el.getBoundingClientRect().bottom <= document.querySelector('footer.lt-status').getBoundingClientRect().top);
    await expect.poll(disjoint, {message: 'El panel de impuestos no queda cortado por la barra'}).toBe(true);
    await expect(panel.getByRole('button', {name:'Listo', exact:true})).toBeInViewport();
    await page.screenshot({path: 'storage/framework/testing/purchase-previews/status-bar-taxes-1791.png'});
    await page.setViewportSize({width: 960, height: 560});
    await expect.poll(bottomGap).toBeLessThanOrEqual(1);
    await expect.poll(sidebarGap).toBeLessThanOrEqual(1);
    await page.keyboard.press('Escape');
    await expect(panel).toBeHidden();
    // Model a long invoice without altering a real purchase or testing stock writes.
    await invoice.evaluate(el => { el.style.minHeight = '150vh'; });
    await page.evaluate(() => window.scrollTo({top: document.documentElement.scrollHeight, behavior: 'instant'}));
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBeGreaterThan(0);
    await expect.poll(bottomGap).toBeLessThanOrEqual(1);
    await page.setViewportSize({width: 390, height: 844});
    await expect(bar).toBeHidden();
    await expect(page.getByRole('navigation', {name:'Destinos principales'})).toBeVisible();
    expect(errors).toEqual([]);
});

