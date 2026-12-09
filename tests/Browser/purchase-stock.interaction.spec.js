import { test, expect } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, closeSync, openSync } from 'node:fs';
import path from 'node:path';

test.use({ baseURL: 'http://127.0.0.1:8031' });
let server;

test.beforeAll(async () => {
    test.setTimeout(120_000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, { recursive: true });
    const directory = path.join(mkdtempSync(path.join(testing, 'invoice-stock-')), 'storage/framework/testing');
    mkdirSync(directory, { recursive: true });
    const database = path.join(directory, 'purchase-browser.sqlite');
    closeSync(openSync(database, 'a'));
    const env = { ...process.env, APP_ENV: 'testing', APP_URL: 'http://127.0.0.1:8031', DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '', CACHE_STORE: 'array', SESSION_DRIVER: 'file', DEBUGBAR_ENABLED: 'false', TELESCOPE_ENABLED: 'false', NIGHTWATCH_ENABLED: 'false', APP_CONFIG_CACHE: path.join(directory, 'unused-config.php') };
    execFileSync('php', ['tests/Browser/support/purchase-fixture.php'], { env, stdio: 'pipe' });
    server = spawn('php', ['-S', '127.0.0.1:8031', path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: path.resolve('public'), env, stdio: 'pipe', windowsHide: true });
    let serverOutput = '';
    server.stdout.on('data', data => { serverOutput += data; });
    server.stderr.on('data', data => { serverOutput += data; });
    for (let attempt = 0; attempt < 60; attempt++) {
        try { if ((await fetch('http://127.0.0.1:8031/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error('Isolated invoice server did not start: ' + serverOutput);
});

test.afterAll(() => { server?.kill(); });

for (const width of [390, 1440]) {
    test('purchase presents last price at gross field and rejects missing content at ' + width + 'px', async ({ page }) => {
        test.setTimeout(120_000);
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/login');
        await page.locator('input[type=email]').fill('purchase-browser@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.includes('/login'));

        const invoice = page.locator('.purchase-invoice');
        const newInvoice = async () => {
            await page.goto('/meals/purchases/new');
            await invoice.getByRole('combobox', { name: 'Proveedor', exact: true }).click();
            await page.getByRole('option', { name: 'Tienda de prueba', exact: true }).click();
            await invoice.getByRole('button', { name: 'Agregar producto', exact: true }).click();
            return invoice.locator('.purchase-line').first();
        };

        let line = await newInvoice();
        await page.getByRole('option', { name: 'Pan de prueba', exact: true }).click();
        await line.getByLabel('Precio con impuestos').fill('6750');
        await expect(line.getByLabel('Precio sin impuestos')).toHaveValue('6.750');
        page.once('dialog', dialog => dialog.accept());
        await invoice.getByRole('button', { name: 'Confirmar compra', exact: true }).click();
        await expect(invoice).toContainText('Confirmada');

        line = await newInvoice();
        await page.getByRole('option', { name: 'Pan de prueba', exact: true }).click();
        const price = line.getByLabel('Precio con impuestos');
        await expect(price).toHaveAccessibleDescription(/Tienda de prueba.*6.750/);
        await expect(line.locator('.purchase-line__product')).not.toContainText('Tienda de prueba');
        await expect(page.locator('body')).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        await page.screenshot({ path: 'storage/framework/testing/purchase-previews/invoice-stock-' + width + '.png', fullPage: true });

        const search = line.getByRole('combobox', { name: 'Producto', exact: true });
        const name = 'Aceite navegador ' + width;
        await search.fill(name);
        await page.getByRole('option', { name: new RegExp(name) }).click();
        const create = page.getByRole('dialog', { name: 'Crear producto' });
        await create.getByLabel('Unidad base').selectOption('ml');
        await create.getByRole('button', { name: 'Crear y usar' }).click();
        await expect(line).toContainText(/contenido para confirmar/);
        await price.fill('6750');
        await expect(line.getByLabel('Precio sin impuestos')).toHaveValue('6.750');
        page.once('dialog', dialog => dialog.accept());
        await invoice.getByRole('button', { name: 'Confirmar compra', exact: true }).click();
        await expect(line.getByLabel('Cantidad')).toHaveAttribute('aria-invalid', 'true');
        await expect(line.getByRole('alert')).toContainText(name);
        await expect(invoice.getByRole('button', { name: 'Guardar borrador', exact: true })).toBeEnabled();
    });
}

for (const width of [390, 1440]) {
    test('purchase detail keeps document actions and currency readable at ' + width + 'px', async ({ page }) => {
        test.setTimeout(120_000);
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/login');
        await page.locator('input[type=email]').fill('purchase-browser@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.includes('/login'));
        await page.goto('/meals/purchases/new');
        const invoice = page.locator('.purchase-invoice');
        await invoice.getByRole('combobox', { name: 'Proveedor', exact: true }).click();
        await page.getByRole('option', { name: 'Tienda de prueba', exact: true }).click();
        await invoice.getByRole('button', { name: 'Agregar producto', exact: true }).click();
        await page.getByRole('option', { name: 'Pan de prueba', exact: true }).click();
        await invoice.getByLabel('Precio con impuestos').fill('9876543');
        await expect(invoice.getByLabel('Precio sin impuestos')).toHaveValue('9.876.543');
        page.once('dialog', dialog => dialog.accept());
        await invoice.getByRole('button', { name: 'Confirmar compra', exact: true }).click();
        await expect(invoice).toContainText('Confirmada');
        const url = new URL(page.url());
        url.searchParams.set('history[q]', 'Pan de prueba');
        url.searchParams.set('history[page]', '2');
        await page.goto(url.href);
        const document = page.locator('.purchase-document');
        await expect(document).toBeVisible();
        await expect(page.locator('.md-module-shell [data-region=navigation]')).toHaveCount(0);
        const back = page.getByRole('link', { name: 'Volver al historial de compras' });
        await expect(page.locator('.lt-topbar').getByRole('link', { name: 'Volver al historial de compras' })).toBeVisible();
        const backUrl = new URL(await back.getAttribute('href'), page.url());
        expect(backUrl.searchParams.get('q')).toBe('Pan de prueba');
        expect(backUrl.searchParams.get('page')).toBe('2');
        const voidButton = document.getByRole('group', { name: 'Acciones de la compra' }).getByRole('button', { name: 'Anular compra' });
        await expect(voidButton).toBeVisible();
        await expect(invoice.getByRole('button', { name: 'Anular compra' })).toHaveCount(0);
        const label = document.locator('.purchase-document__label').last();
        if (width === 390) await expect(label).toBeVisible();
        else await expect(label).not.toBeVisible();
        const widths = await document.locator('.purchase-invoice__table').evaluate(el => {
            const hasClipping = [...el.querySelectorAll('.purchase-document__money')].some(money => {
                const text = new Range();
                text.selectNodeContents(money);
                const bounds = text.getBoundingClientRect();
                const frame = el.getBoundingClientRect();
                return text.getClientRects().length !== 1 || bounds.right > frame.right + 1 || bounds.left < frame.left - 1;
            });
            return { tableFits: el.scrollWidth <= el.clientWidth + 1, pageFits: window.document.documentElement.scrollWidth <= innerWidth, hasClipping };
        });
        expect(widths).toEqual({ tableFits: true, pageFits: true, hasClipping: false });
        await page.screenshot({ path: 'storage/framework/testing/purchase-previews/purchase-detail-' + width + '.png', fullPage: true });
        await voidButton.click();
        const confirmation = page.getByRole('dialog', { name: 'Anular compra' });
        await expect(confirmation).toContainText('Se revertirá el inventario');
        await confirmation.getByRole('button', { name: 'Cancelar', exact: true }).click();
        await expect(confirmation).not.toBeVisible();
        await expect(invoice).toContainText('Confirmada');
        await voidButton.click();
        await confirmation.getByRole('button', { name: 'Anular compra', exact: true }).click();
        await expect(invoice).toContainText('Anulada');
        await expect(voidButton).toHaveCount(0);
        await back.click();
        await page.waitForURL(url => url.pathname.endsWith('/meals/purchases') && url.searchParams.get('page') === '2');
    });
}

