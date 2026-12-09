import {test, expect} from '@playwright/test';
import {spawn, execFileSync} from 'node:child_process';
import {mkdirSync, mkdtempSync, closeSync, openSync} from 'node:fs';
import path from 'node:path';

const address = '127.0.0.1:' + (process.env.MISO_MARKET_BROWSER_PORT ?? '8079');
const host = 'http://' + address;
const fixture = 'tests/Browser/support/market-catalog-fixture.php';
test.use({baseURL: host, serviceWorkers: 'block'});
test.describe.configure({mode: 'serial'});
let server;
let env;

test.beforeAll(async () => {
    test.setTimeout(120_000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, {recursive: true});
    const directory = mkdtempSync(path.join(testing, 'market-catalog-'));
    const database = path.join(directory, 'market-catalog-browser.sqlite');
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
    test('build a market list without selecting a presentation at ' + width, async ({page}, info) => {
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setViewportSize({width, height: 850});
        await page.goto('/login');
        await page.locator('input[type=email]').fill('market-catalog@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.endsWith('/login'));
        await page.goto('/meals/recipes');
        const moduleTabs = page.getByRole('navigation', {name: 'Vistas del módulo', exact: true});
        const top = async () => (await moduleTabs.boundingBox()).y;
        await expect(moduleTabs.getByRole('link', {name: 'Recetas', exact: true})).toHaveAttribute('aria-current', 'page');
        const recipesTop = await top();
        for (const [name, route] of [['Ingredientes', 'ingredients'], ['Ajustes', 'settings'], ['Compras', 'shopping']]) {
            await moduleTabs.getByRole('link', {name, exact: true}).click();
            await page.waitForURL(url => url.pathname === '/meals/' + route);
            await expect(moduleTabs.getByRole('link', {name, exact: true})).toHaveAttribute('aria-current', 'page');
            await expect.poll(async () => Math.abs(recipesTop - await top())).toBeLessThanOrEqual(1);
        }

        const bulk = page.getByRole('dialog', {name: 'Agregar ingredientes en bloque'});
        await expect(page.getByRole('button', {name: 'Agregar varios', exact: true})).toHaveCount(0);
        const fabMenu = width < 768 ? 'Agregar al mercado' : 'Más acciones de creación';
        await page.getByRole('button', {name: fabMenu, exact: true}).filter({visible: true}).first().click();
        await page.getByRole('menuitem', {name: 'Agregar varios', exact: true}).click();
        await expect(bulk).toBeVisible();
        await expect(bulk.getByText('Asistente de compras', {exact: true})).toBeVisible();
        await bulk.getByRole('button', {name: 'Cerrar', exact: true}).click();
        await expect(bulk).not.toBeVisible();
        await page.screenshot({path: info.outputPath('compras-sin-fila-' + width + '.png')});
        await page.getByRole('button', {name: 'Agregar al mercado', exact: true}).filter({visible: true}).first().click();
        const menuItem = page.getByRole('menuitem', {name: 'Agregar al mercado', exact: true});
        if (await menuItem.isVisible()) await menuItem.click();
        const dialog = page.getByRole('dialog', {name: 'Agregar al mercado'});
        await expect(dialog).toBeVisible();
        const fruits = dialog.getByRole('button', {name: 'Frutas del mercado', exact: true});
        await fruits.scrollIntoViewIfNeeded();
        await expect(fruits.locator('strong')).toBeInViewport();
        expect(await fruits.evaluate(el => el.getBoundingClientRect().bottom >= el.querySelector('strong').getBoundingClientRect().bottom)).toBe(true);
        await expect.poll(() => fruits.locator('img').evaluate(image => image.complete && image.naturalWidth > 0)).toBe(true);
        await page.screenshot({path: info.outputPath('categorias-' + width + '.png')});
        await fruits.click();
        await dialog.getByRole('button', {name: 'Agregar Manzana', exact: true}).click();
        await dialog.getByRole('button', {name: 'Aumentar Manzana', exact: true}).click();
        await expect(dialog.getByRole('group', {name: 'Cantidad de Manzana'})).toContainText('2');
        await dialog.getByRole('searchbox', {name: 'Buscar en el catálogo'}).fill('vegetal');
        await dialog.getByRole('button', {name: 'Agregar Aceite', exact: true}).click();
        const checkout = dialog.getByRole('button', {name: 'Ver lista · 2 productos', exact: true});
        await expect(checkout).toBeVisible();
        await expect(checkout).toBeInViewport();
        const dialogFits = await dialog.evaluate(el => el.scrollWidth <= el.clientWidth + 1);
        expect(dialogFits).toBe(true);
        await page.screenshot({path: info.outputPath('mercado-' + width + '.png')});
        await checkout.click();
        await expect(dialog).not.toBeVisible();
        await expect(page.getByRole('button', {name: 'Acciones de Manzana'})).toBeVisible();
        await expect(page.getByRole('button', {name: 'Acciones de Aceite'})).toBeVisible();
        const list = page.locator('#meal-shopping');
        const table = list.locator('table.shopping-table');
        await expect(table.locator('caption')).toHaveText('Productos por comprar');
        await expect(table.locator('thead th')).toHaveText(['Producto', 'Cantidad', 'Subtotal estimado', 'Acciones']);
        await expect(list.getByRole('heading', {name: 'Total estimado', exact: true})).toHaveCount(0);
        const summary = page.locator('.shopping-summary');
        await expect(summary).toBeVisible();
        await expect(summary).toContainText('6.800');
        await expect(summary).toContainText('Solo incluye los productos con precio.');
        if (width >= 1200) {
            expect((await summary.boundingBox()).x).toBeGreaterThan((await list.boundingBox()).x);
            await expect(table.getByRole('columnheader', {name:'Subtotal estimado'})).toBeInViewport();
        } else {
            expect((await summary.boundingBox()).y).toBeGreaterThan((await list.boundingBox()).y);
            await expect(table.getByText('Cantidad:', {exact: true}).first()).toBeVisible();
        }
        await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
        await page.screenshot({path: info.outputPath('tabla-y-resumen-' + width + '.png')});
        const offers = table.getByRole('button', {name: 'Ver precios de Aceite en 1 tienda', exact: true});
        await expect(offers).toHaveText('1');
        const row = offers.locator('xpath=ancestor::tr');
        const subtotal = row.locator('.shopping-table__subtotal');
        const amount = subtotal.locator(':scope > span');
        await expect(amount).toContainText('6.800');
        const badgeBox = await offers.boundingBox();
        const amountBox = await amount.boundingBox();
        const badge = offers.locator('.shopping-table__store-badge');
        const badgeVisual = await badge.boundingBox();
        expect(badgeVisual.x).toBeGreaterThanOrEqual(amountBox.x + amountBox.width);
        expect(badgeVisual.width).toBeGreaterThan(badgeVisual.height);
        expect(badgeVisual.height).toBeLessThanOrEqual(17);
        await expect(badge).toHaveCSS('border-radius', '4px');
        expect(Math.abs((badgeBox.y + badgeBox.height / 2) - (amountBox.y + amountBox.height / 2))).toBeLessThan(2);
        await expect(table.getByRole('button', {name: 'Ver precios de Manzana', exact: false})).toHaveCount(0);
        const before = await row.boundingBox();
        await offers.click();
        const prices = page.getByRole('dialog', {name: 'Precios de Aceite'});
        await expect(prices).toBeVisible();
        await expect(prices.getByRole('heading', {name: 'Tienda de prueba', exact: true})).toBeVisible();
        await expect(prices.getByRole('link', {name: 'Comparar precios'})).toBeInViewport();
        await expect(prices.getByRole('link', {name: 'Comparar precios'})).toHaveAttribute('href', /\/compare$/);
        expect((await row.boundingBox()).height).toBeCloseTo(before.height, 0);
        await page.screenshot({path: info.outputPath('precios-por-tienda-' + width + '.png')});
        await prices.getByRole('button', {name: 'Cerrar', exact: true}).last().click();
        await expect(prices).not.toBeVisible();
        page.on('dialog', confirmation => confirmation.accept());
        for (const product of ['Manzana', 'Aceite']) {
            const rowMenu = page.getByRole('button', {name: 'Acciones de ' + product});
            await rowMenu.click();
            await page.getByRole('menuitem', {name: 'Quitar ' + product + ' de la lista'}).click();
            await expect(rowMenu).toHaveCount(0);
        }
        expect(errors).toEqual([]);

    });
}



async function loginScannerTest(page) {
    await page.setViewportSize({width: 390, height: 844});
    await page.goto('/login');
    await page.locator('input[type=email]').fill('market-catalog@example.test');
    await page.locator('#login-pw').fill('browser-test-password');
    await page.locator('[data-login-submit]').click();
    await page.waitForURL(url => !url.pathname.endsWith('/login'));
}

async function openMobileScanner(page) {
    await loginScannerTest(page);
    await page.goto('/meals/shopping');
    await page.getByRole('button', {name: 'Agregar al mercado', exact: true}).filter({visible: true}).first().click();
    const entry = page.getByRole('menuitem', {name: 'Agregar al mercado', exact: true});
    if (await entry.isVisible()) await entry.click();
    const dialog = page.getByRole('dialog', {name: 'Agregar al mercado'});
    await dialog.getByRole('button', {name: 'Escanear código'}).click();
    return dialog;
}

test('camera decodes a synthetic EAN-13 capture and releases the tracks without adding it', async ({page}, info) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => {
        window.cameraCalls = 0;
        window.lastCameraTrack = null;
        const left = ['0001101','0011001','0010011','0111101','0100011','0110001','0101111','0111011','0110111','0001011'];
        const parity = ['LLLLLL','LLGLGG','LLGGLG','LLGGGL','LGLLGG','LGGLLG','LGGGLL','LGLGLG','LGLGGL','LGGLGL'];
        const invert = bits => Array.from(bits, bit => bit === '1' ? '0' : '1').join('');
        const code = '5099900000000';
        const first = Array.from(code.slice(1,7), (digit, i) => parity[code[0]][i] === 'L' ? left[digit] : [...invert(left[digit])].reverse().join('')).join('');
        const last = Array.from(code.slice(7), digit => invert(left[digit])).join('');
        const bits = '0000000000000101' + first + '01010' + last + '1010000000000000';
        Object.defineProperty(navigator.mediaDevices, 'getUserMedia', {configurable: true, value: async () => {
            window.cameraCalls += 1;
            const canvas = document.createElement('canvas');
            canvas.width = bits.length * 5;
            canvas.height = 220;
            const stream = canvas.captureStream(12);
            window.lastCameraTrack = stream.getVideoTracks()[0];
            const ctx = canvas.getContext('2d');
            const draw = () => {
                ctx.fillStyle = 'white';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = 'black';
                Array.from(bits).forEach((bit, i) => {
                    if (bit === '1') ctx.fillRect(i * 5, 30, 5, 145);
                });
            };
            draw();
            const redraw = setInterval(() => {
                if (window.lastCameraTrack.readyState === 'ended') clearInterval(redraw);
                else { draw(); window.lastCameraTrack.requestFrame?.(); }
            }, 100);
            return stream;
        }});
    });

    const dialog = await openMobileScanner(page);
    await expect(dialog.getByText('Presentación encontrada')).toBeVisible();
    await expect(dialog.getByRole('textbox', {name:'Código de barras'})).toHaveValue('5099900000000');
    await expect(dialog.getByRole('button', {name:/Agregar Leche del escáner/})).toBeVisible();
    await expect.poll(() => page.evaluate(() => window.lastCameraTrack.readyState)).toBe('ended');
    expect(await page.evaluate(() => window.cameraCalls)).toBe(1);
    await expect(dialog.getByText('Apunta al código de barras.')).not.toBeVisible();
    await expect(dialog.locator('video')).not.toBeVisible();
    expect(errors).toEqual([]);
    await page.screenshot({path: info.outputPath('escanear-codigo-movil.png')});
});

test('permission denial allows manual lookup and explicit add, one line only', async ({page}) => {
    await page.addInitScript(() => {
        Object.defineProperty(navigator.mediaDevices, 'getUserMedia', {configurable: true, value: async () => {
            throw new DOMException('No permission', 'NotAllowedError');
        }});
    });
    const dialog = await openMobileScanner(page);
    await expect(dialog.getByText('No se permitió usar la cámara. Escribe el código.')).toBeVisible();
    const code = dialog.getByRole('textbox', {name: 'Código de barras'});
    await expect(code).toBeFocused();
    await code.fill('05099900000000');
    await code.press('Enter');
    await expect(dialog.getByText('Presentación encontrada')).toBeVisible();
    const add = dialog.getByRole('button', {name: /Agregar Leche del escáner/});
    await add.click();
    await expect(dialog.getByRole('button', {name: 'Ver lista · 1 producto', exact: true})).toBeVisible();
    await expect(dialog.getByRole('region', {name: 'Buscar por código'})).not.toBeVisible();
    await dialog.getByRole('button', {name: 'Escanear código'}).click();
    await code.fill('05099900000000');
    await code.press('Enter');
    await expect(dialog.getByText('En la lista', {exact: true})).toBeVisible();
    await expect(add).toHaveCount(0);
    await dialog.getByRole('button', {name: 'Buscar por nombre'}).click();
    await expect(dialog.getByRole('searchbox', {name: 'Buscar en el catálogo'})).toBeFocused();
});


test('the document scanner selects a count ingredient or the exact invoice presentation', async ({page}) => {
    await page.addInitScript(() => {
        Object.defineProperty(navigator.mediaDevices, 'getUserMedia', {configurable: true, value: async () => {
            throw new DOMException('No permission', 'NotAllowedError');
        }});
    });
    await loginScannerTest(page);

    async function submitCode(code) {
        await page.getByRole('button', {name: 'Escanear código', exact: true}).click();
        const region = page.getByRole('region', {name: 'Buscar por código'});
        await region.getByRole('textbox', {name: 'Código de barras'}).fill(code);
        await region.getByRole('button', {name: 'Buscar código', exact: true}).click();
        return region;
    }

    await page.goto('/meals/inventory/new/count');
    const reader = await submitCode('5099900000000');
    await reader.getByRole('button', {name: /Usar Leche del escáner/}).click();
    const row = page.locator('#count-line-0');
    await expect(row.getByRole('spinbutton', {name: 'Existencias contadas'})).toBeFocused();
    await expect(row.getByRole('spinbutton', {name: 'Existencias contadas'})).toHaveValue('');
    await row.getByRole('spinbutton', {name: 'Existencias contadas'}).fill('0');
    await (await submitCode('5099900000000')).getByRole('button', {name: /Usar Leche del escáner/}).click();
    await expect(row.getByRole('spinbutton', {name: 'Existencias contadas'})).toHaveValue('0');
    await expect(page.locator('[id^=count-line-]')).toHaveCount(1);

    await page.goto('/meals/purchases/new');
    await (await submitCode('5099900000000')).getByRole('button', {name: /Usar Leche del escáner/}).click();
    const purchaseRow = page.locator('#invoice-line-0');
    await expect(purchaseRow).toContainText('Leche del escáner');
    await expect(purchaseRow.getByRole('spinbutton', {name: 'Cantidad'})).toBeFocused();
    await expect(page.locator('[id^=invoice-line-]')).toHaveCount(1);
    const unknown = await submitCode('000012');
    await expect(unknown.getByText('Ese código aún no está en tu catálogo.')).toBeVisible();
    await unknown.getByRole('button', {name: 'Registrar presentación'}).click();
    const create = page.getByRole('dialog', {name: 'Registrar presentación'});
    await expect(create.getByRole('textbox', {name: 'Código de barras'})).toHaveValue('000012');
    await create.getByRole('button', {name: 'Cerrar', exact: true}).click();
    await expect(create).not.toBeVisible();
    await expect(page.locator('[id^=invoice-line-]')).toHaveCount(1);
});


for (const width of [390, 1440]) {
    test('foto de presentación visible en catálogo, ficha y carrito a ' + width, async ({page}, info) => {
        await page.setViewportSize({width, height: 850});
        await page.goto('/login');
        await page.locator('input[type=email]').fill('market-catalog@example.test');
        await page.locator('#login-pw').fill('browser-test-password');
        await page.locator('[data-login-submit]').click();
        await page.waitForURL(url => !url.pathname.endsWith('/login'));
        await page.goto('/meals/ingredients?q=Mermelada');
        const link = page.getByRole('link', {name: 'Mermelada de prueba', exact: true});
        const catalogRow = page.getByRole('row').filter({has: link});
        const loaded = async element => {
            await expect(element).toBeVisible();
            await expect.poll(() => element.evaluate(e => e.complete && e.naturalWidth === 480)).toBe(true);
        };
        await loaded(catalogRow.locator('img.purchase-product-thumbnail'));
        await page.screenshot({path: info.outputPath('foto-listado-' + width + '.png')});
        await link.click();
        await loaded(page.getByRole('region', {name: 'Resumen del ingrediente'}).locator('img.purchase-product-thumbnail'));
        await page.screenshot({path: info.outputPath('foto-ficha-' + width + '.png')});
        await page.goto('/meals/shopping');
        await page.getByRole('button', {name: 'Agregar al mercado', exact: true}).filter({visible: true}).first().click();
        const menuItem = page.getByRole('menuitem', {name: 'Agregar al mercado', exact: true});
        if (await menuItem.isVisible()) await menuItem.click();
        const dialog = page.getByRole('dialog', {name: 'Agregar al mercado'});
        await dialog.getByRole('searchbox', {name: 'Buscar en el catálogo'}).fill('Mermelada');
        const tile = dialog.locator('.market-products .market-tile').filter({hasText: 'Mermelada de prueba'});
        await loaded(tile.locator('img'));
        const quantity = tile.getByRole('button', {name: 'Agregar Mermelada de prueba', exact: true});
        if (await quantity.isVisible()) await quantity.click();
        await dialog.getByRole('button', {name: /Ver lista/}).click();
        await expect(dialog).not.toBeVisible();
        const cart = page.locator('#meal-shopping table.shopping-table').getByRole('row').filter({hasText: 'Mermelada de prueba'});
        await loaded(cart.locator('img.purchase-product-thumbnail'));
        await page.screenshot({path: info.outputPath('foto-carrito-' + width + '.png')});
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
    });
}
