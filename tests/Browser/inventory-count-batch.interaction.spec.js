import {test, expect} from '@playwright/test';
import {spawn, execFileSync} from 'node:child_process';
import {mkdirSync, mkdtempSync, closeSync, openSync} from 'node:fs';
import path from 'node:path';

const address = '127.0.0.1:' + (process.env.MISO_COUNT_BROWSER_PORT ?? '8045');
const host = 'http://' + address;
const fixture = 'tests/Browser/support/inventory-count-batch-fixture.php';
test.use({baseURL: host, serviceWorkers: 'block'});
test.describe.configure({mode: 'serial'});
let server;
let env;

test.beforeAll(async () => {
    test.setTimeout(120_000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, {recursive: true});
    const directory = mkdtempSync(path.join(testing, 'inventory-count-batch-'));
    const database = path.join(directory, 'inventory-count-batch-browser.sqlite');
    closeSync(openSync(database, 'a'));
    env = {...process.env, APP_ENV: 'testing', APP_URL: host, DB_CONNECTION: 'sqlite', DB_DATABASE: database,
        DB_URL: '', CACHE_STORE: 'array', SESSION_DRIVER: 'file', DEBUGBAR_ENABLED: 'false', TELESCOPE_ENABLED: 'false',
        NIGHTWATCH_ENABLED: 'false', APP_CONFIG_CACHE: path.join(directory, 'unused-config.php')};
    execFileSync('php', [fixture], {env, stdio: 'pipe'});
    server = spawn('php', ['-S', address, path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
        {cwd: path.resolve('public'), env, stdio: 'pipe', windowsHide: true});
    let log = '';
    server.stdout.on('data', data => { log += data; });
    server.stderr.on('data', data => { log += data; });
    for (let attempt = 0; attempt < 60; attempt++) {
        if (server.exitCode !== null) throw new Error(log);
        try { if ((await fetch(host + '/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error(log);
});
test.afterAll(() => { server?.kill(); });

for (const width of [390, 1440]) {
    test('preload an inventory count without recording blank rows at ' + width + 'px', async ({ page }, info) => {
        test.setTimeout(90_000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setViewportSize({width, height: 900});
        await page.goto('/login');
        await page.locator('input[type=email]').fill('inventory-count-batch@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.endsWith('/login'));
        await page.goto('/meals/inventory/new/count');
        await page.getByLabel('Motivo (opcional)').fill('Conteo prueba ' + width);
        const grid = page.locator('.inventory-editor__lines');
        const actions = page.locator('[data-document-line-actions]');
        const group = actions.getByRole('button', {name: 'Agregar por grupo', exact: true});
        const scope = page.getByRole('dialog', {name: 'Agregar por grupo', exact: true});
        const rows = grid.locator('.inventory-editor__row');
        const groupBelowGrid = () => actions.evaluate((el) =>
            el.getBoundingClientRect().top >= el.previousElementSibling.getBoundingClientRect().bottom - 1);
        await expect.poll(groupBelowGrid).toBe(true);
        await expect(page.locator('.inventory-editor__header, .purchase-invoice__header').getByRole('button', {name: 'Agregar por grupo'})).toHaveCount(0);
        await expect(page.locator('form.inventory-editor').getByLabel('Ubicación habitual')).toHaveCount(0);
        await expect(scope).not.toBeVisible();
        await group.click();
        await scope.getByLabel('Ubicación habitual').selectOption({label: 'Cocina'});
        await scope.getByLabel('Categoría', {exact: true}).selectOption({label: 'Limpieza'});
        const add = scope.getByRole('button', {name: 'Agregar ingredientes', exact: true});
        await add.click();
        await expect(scope).not.toBeVisible();
        await expect(rows).toHaveCount(2);
        await expect(rows.nth(0)).toContainText('Cocina › Gabinete');
        const first = rows.nth(0).getByRole('spinbutton');
        await expect(first).toHaveValue('');
        await first.fill('0');
        await group.click();
        await add.click();
        await expect(scope.getByRole('status')).toContainText('No hay ingredientes nuevos');
        await expect(rows).toHaveCount(2);
        await scope.getByLabel('Categoría', {exact: true}).selectOption('');
        await add.click();
        await expect(scope).not.toBeVisible();
        await expect(rows).toHaveCount(3);
        await expect(rows.nth(2)).toContainText('Arroz');
        await expect(first).toHaveValue('0');
        await expect(rows.nth(1).getByRole('spinbutton')).toHaveValue('');
        await expect(page.getByText('Limpiador baño', {exact: true})).toHaveCount(0);
        await expect(actions.getByRole('button', {name: 'Agregar ingrediente', exact: true})).toBeVisible();
        await expect.poll(groupBelowGrid).toBe(true);
        await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        await actions.evaluate(el => el.scrollIntoView({block: 'center'}));
        await expect.poll(() => group.evaluate(el => {
            const b = el.getBoundingClientRect();
            return el.contains(document.elementFromPoint(b.x + b.width / 2, b.y + b.height / 2));
        })).toBe(true);
        const dimension = await rows.first().locator('.purchase-line__qty').evaluate(el => {
            const input = el.querySelector('input').getBoundingClientRect();
            const unit = el.querySelector('.purchase-line__unit').getBoundingClientRect();
            return {top: unit.top - input.top, bottom: input.bottom - unit.bottom};
        });
        expect(dimension.top).toBeGreaterThanOrEqual(0);
        expect(dimension.top).toBeLessThanOrEqual(2);
        expect(dimension.bottom).toBeGreaterThanOrEqual(0);
        expect(dimension.bottom).toBeLessThanOrEqual(2);
        await page.screenshot({path: info.outputPath('conteo-pie-' + width + '.png')});
        await page.getByRole('button', {name: 'Registrar conteo', exact: true}).click();
        await page.waitForURL(url => /^\/meals\/inventory\/[0-9a-f-]+$/.test(url.pathname));
        const state = JSON.parse(execFileSync('php', [fixture, '--state', String(width)], {env, encoding:'utf8'}));
        expect(state).toEqual({lines: 1, stock: {Esponja: 0, Jabón: 6, Arroz: 7, 'Limpiador baño': 8}});
        expect(errors).toEqual([]);
    });
}

for (const width of [390, 1440]) {
    test('count an opened package from its row at ' + width + 'px', async ({page}, info) => {
        test.setTimeout(90_000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setViewportSize({width, height: 900});
        await page.goto('/login');
        await page.locator('input[type=email]').fill('inventory-count-batch@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.endsWith('/login'));
        await page.goto('/meals/inventory/new/count');
        await page.getByRole('button', {name: 'Agregar por grupo', exact: true}).click();
        const dialog = page.getByRole('dialog', {name: 'Agregar por grupo', exact: true});
        await dialog.getByLabel('Ubicación habitual').selectOption({label: 'Cocina'});
        await dialog.getByRole('button', {name: 'Agregar ingredientes', exact: true}).click();
        const row = page.locator('.inventory-editor__row').filter({hasText: 'Jabón'});
        await expect(row.getByLabel('Completos')).toHaveCount(0);
        await row.getByRole('button', {name: 'Contar por envase'}).click();
        const panel = row.getByRole('region', {name: 'Contar Jabón por envase'});
        await expect(panel.getByLabel('Presentación')).not.toHaveValue('');
        await panel.getByLabel('Completos').fill('2');
        await panel.getByRole('button', {name: '50 %', exact: true}).click();
        await expect(panel.getByLabel('Queda (%)')).toHaveValue('50');
        await expect(page.getByRole('dialog', {name: 'Contar Jabón por envase'})).toHaveCount(0);
        await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        await panel.getByRole('button', {name: 'Aplicar', exact: true}).evaluate(el => el.scrollIntoView({block: 'center'}));
        await page.screenshot({path: info.outputPath('conteo-por-envase-' + width + '.png')});
        await panel.getByRole('button', {name: 'Aplicar', exact: true}).click();
        await expect(panel).toHaveCount(0);
        await expect(row.getByRole('status')).toHaveText('Aprox. 2,5 unidades');
        await page.getByRole('button', {name: 'Registrar conteo', exact: true}).click();
        await page.waitForURL(url => /^\/meals\/inventory\/[0-9a-f-]+$/.test(url.pathname));
        await expect(page.getByText('Conteo estimado por envases')).toBeVisible();
        expect(errors).toEqual([]);
    });
}
