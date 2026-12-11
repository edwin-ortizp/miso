import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, closeSync, openSync, unlinkSync, existsSync } from 'node:fs';
import path from 'node:path';

// CHG-221: captura rápida en el editor de tareas.
const PORT = 8071;
const directory = path.resolve('storage/framework/testing');
const database = path.join(directory, 'quick-capture-browser.sqlite');
let server;
test.describe.configure({ mode: 'serial' });
test.use({ baseURL: `http://127.0.0.1:${PORT}` });

test.beforeAll(async () => {
    mkdirSync(directory, { recursive: true });
    const compiledViews = path.join(directory, 'quick-capture-browser-views');
    mkdirSync(compiledViews, { recursive: true });
    closeSync(openSync(database, 'a'));
    const env = { ...process.env, APP_ENV: 'testing', APP_URL: `http://127.0.0.1:${PORT}`, DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '',
        VIEW_COMPILED_PATH: compiledViews, CACHE_STORE: 'array', SESSION_DRIVER: 'file', DEBUGBAR_ENABLED: 'false',
        GAME_IMAGE_BASE_URL: '', TELESCOPE_ENABLED: 'false', NIGHTWATCH_ENABLED: 'false',
        APP_CONFIG_CACHE: path.join(directory, 'unused-quick-capture-config.php') };
    execFileSync('php', ['tests/Browser/support/quick-capture-fixture.php'], { env, encoding: 'utf8' });
    server = spawn('php', ['-S', `127.0.0.1:${PORT}`, path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
        { cwd: path.resolve('public'), env, stdio: 'ignore', windowsHide: true });
    for (let i = 0; i < 60; i++) {
        try { if ((await fetch(`http://127.0.0.1:${PORT}/login`)).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 300));
    }
    throw Error('Quick capture server did not start');
});

test.afterAll(async () => {
    if (server && server.exitCode === null) {
        const stopped = new Promise(resolve => server.once('exit', resolve));
        server.kill();
        await stopped;
    }
    for (const suffix of ['', '-wal', '-shm']) {
        const target = database + suffix;
        if (path.dirname(target) !== directory) throw Error('Unsafe fixture cleanup');
        if (existsSync(target)) unlinkSync(target);
    }
});

async function openNewTask(page) {
    await page.goto('/login');
    await page.locator('input[type=email]').fill('capture@example.test');
    await page.locator('input[type=password]').fill('browser-test-password');
    await page.locator('button[type=submit]').click();
    await page.waitForURL(url => !url.pathname.includes('/login'));
    await page.goto('/tasks/list');
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('task-editor', { detail: { action: 'openForm' } })));
    const input = page.locator('#task-editor-quick-capture');
    await expect(input).toBeVisible();
    return input;
}

for (const viewport of [{ name: 'escritorio', width: 1280, height: 900 }, { name: 'móvil', width: 390, height: 780 }]) {
    test(`escribe una tarea en un renglón (${viewport.name})`, async ({ page }) => {
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setViewportSize({ width: viewport.width, height: viewport.height });
        const input = await openNewTask(page);

        // La lista de @ sale del índice local: escribir no pide nada más al servidor.
        await input.click();
        await input.pressSequentially('Llamar a @');
        await expect(page.locator('#task-editor-quick-capture-list')).toBeVisible();
        const requests = [];
        page.on('request', request => { if (request.url().includes('/quick-capture/index')) requests.push(request.url()); });
        await input.pressSequentially('an');
        const option = page.locator('#task-editor-quick-capture-list [role=option]').first();
        await expect(option).toHaveText(/Ana Gómez/);
        const box = await page.locator('#task-editor-quick-capture-list').boundingBox();
        expect(box.x).toBeGreaterThanOrEqual(0);
        expect(box.x + box.width).toBeLessThanOrEqual(viewport.width);
        await input.press('Enter');
        await expect(input).toHaveValue('Llamar a @"Ana Gómez" ');
        expect(requests).toEqual([]);

        await input.pressSequentially('mañana a las 3 #tra');
        await input.press('Enter');
        await input.pressSequentially('!1 ~30m');

        const chips = page.locator('.md-quick-capture__chip');
        await expect(chips).toHaveCount(5, { timeout: 15000 });
        await expect(page.locator('#task-editor-task-title')).toHaveValue('Llamar a Ana Gómez');
        await expect(chips.filter({ hasText: '3:00 p. m.' })).toBeVisible();

        // La hora supuesta se corrige en un toque.
        await page.getByRole('button', { name: 'Cambiar a a. m.' }).click();
        await expect(chips.filter({ hasText: '3:00 a. m.' })).toBeVisible();
        await page.getByRole('button', { name: 'Cambiar a p. m.' }).click();
        await expect(chips.filter({ hasText: '3:00 p. m.' })).toBeVisible();

        await page.screenshot({ path: `storage/framework/testing/playwright/quick-capture/${viewport.name}.png` });
        const results = await new AxeBuilder({ page }).include('.md-quick-capture').analyze();
        expect(results.violations.map(v => v.id)).toEqual([]);
        expect(errors).toEqual([]);
    });
}

test('un nombre repetido pide elegir y un número de tarea no es hora', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    const input = await openNewTask(page);
    await input.fill('Revisar la tarea número 9 con @juan');
    await input.dispatchEvent('input');
    await expect(page.locator('#task-editor-quick-capture-list')).toBeVisible();
    await input.press('Escape');
    await expect(page.locator('#task-editor-quick-capture-list')).toBeHidden();
    const pending = page.locator('.md-quick-capture__chip--pending');
    await expect(pending).toContainText('¿Cuál juan?');
    await expect(page.locator('.md-quick-capture__chip')).toHaveCount(1);
    await pending.getByRole('button', { name: 'Juan Torres' }).click();
    await expect(page.locator('.md-quick-capture__chip--pending')).toHaveCount(0);
    await expect(page.locator('#task-editor-task-title')).toHaveValue('Revisar la tarea número 9 con Juan Torres');
});
