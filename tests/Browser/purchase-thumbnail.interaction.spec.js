import { test, expect } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, closeSync, openSync } from 'node:fs';
import path from 'node:path';

const origin = 'http://127.0.0.1:8037';
test.use({ baseURL: origin });
test.describe.configure({ mode: 'serial' });
let server, fixture;

test.beforeAll(async () => {
    test.setTimeout(120_000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, { recursive: true });
    const directory = path.join(mkdtempSync(path.join(testing, 'purchase-thumbnail-')), 'storage/framework/testing');
    mkdirSync(directory, { recursive: true });
    const database = path.join(directory, 'purchase-browser.sqlite');
    closeSync(openSync(database, 'a'));
    const env = {
        ...process.env, APP_ENV: 'testing', APP_URL: origin, DB_CONNECTION: 'sqlite',
        DB_DATABASE: database, DB_URL: '', CACHE_STORE: 'array', SESSION_DRIVER: 'file',
        DEBUGBAR_ENABLED: 'false', TELESCOPE_ENABLED: 'false', NIGHTWATCH_ENABLED: 'false',
        APP_CONFIG_CACHE: path.join(directory, 'unused-config.php'),
    };
    fixture = JSON.parse(execFileSync('php', ['tests/Browser/support/purchase-thumbnail-fixture.php'], { env, encoding: 'utf8' }));
    server = spawn('php', ['-S', '127.0.0.1:8037', path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: path.resolve('public'), env, stdio: 'pipe', windowsHide: true });
    let output = '';
    server.stdout.on('data', chunk => { output += chunk; });
    server.stderr.on('data', chunk => { output += chunk; });
    for (let i = 0; i < 50; i++) {
        try { if ((await fetch(origin + '/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error('Isolated thumbnail server did not start: ' + output);
});

test.afterAll(() => server?.kill());

for (const width of [390, 1440]) {
    test('purchase creation and detail use compact photo at ' + width + 'px', async ({ page }, testInfo) => {
        test.setTimeout(120_000);
        await page.setViewportSize({ width, height: 900 });
        const thumbnailPath = '/meals/purchase-thumbnails/' + fixture.item + '/' + fixture.variant;
        // The Feature test verifies real WebP delivery. For visual geometry, inject a
        // clearly synthetic fixture without touching the real media storage.
        await page.route(url => url.pathname === thumbnailPath, route => route.fulfill({
            contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><rect x="1" y="3" width="22" height="18" rx="4" fill="#bd6c26"/><path d="M6 12h12M7 8h10" stroke="#fff3df" stroke-width="2"/></svg>',
        }));

        await page.goto('/login');
        await page.locator('input[type=email]').fill('purchase-browser@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.includes('/login'));
        await page.goto('/meals/purchases/new');
        await page.getByRole('button', { name: 'Agregar producto', exact: true }).click();
        const row = page.locator('.purchase-line').first();
        await page.getByRole('option', { name: /Pan de prueba.*Paquete/ }).click();
        const image = row.locator('.purchase-line__product img');
        await expect(image).toBeVisible();
        await expect.poll(() => image.evaluate(el => el.naturalWidth)).toBe(24);
        const input = row.getByRole('combobox', { name: 'Producto', exact: true });
        const imageBox = await image.boundingBox();
        const inputBox = await input.boundingBox();
        expect(imageBox.width).toBe(24);
        expect(inputBox.x).toBeGreaterThanOrEqual(imageBox.x + 24);
        expect(Math.abs((imageBox.y + imageBox.height / 2) - (inputBox.y + inputBox.height / 2))).toBeLessThan(14);
        if (width === 1440) {
            const qtyBox = await row.locator('.purchase-line__qty input').boundingBox();
            expect(Math.abs(inputBox.y - qtyBox.y)).toBeLessThanOrEqual(1);
        }
        await row.screenshot({ path: testInfo.outputPath('miniatura-en-compra-' + width + '.png') });
        if (width === 390) {
            await row.locator('.purchase-line__summary').click();
            await expect(row.locator('.purchase-line__summary img')).toBeVisible();
            await expect(image).toBeHidden();
        }

        await page.goto('/meals/purchases/' + fixture.purchase);
        const products = page.locator('.purchase-document__product');
        await expect(products.filter({ hasText: 'Pan de prueba' }).locator('img')).toBeVisible();
        await expect(products.filter({ hasText: 'Leche de prueba' }).locator('img')).toHaveCount(0);
        await page.locator('.purchase-document').screenshot({ path: testInfo.outputPath('miniatura-detalle-' + width + '.png') });
        await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(0);

        await page.unrouteAll();
        await page.route(url => url.pathname === thumbnailPath, route => route.fulfill({ status: 404 }));
        await page.reload();
        await expect(products.filter({ hasText: 'Pan de prueba' }).locator('img')).toBeHidden();
        await expect(products.filter({ hasText: 'Pan de prueba' })).toBeVisible();
    });
}
