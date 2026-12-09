import { test, expect } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, closeSync, openSync } from 'node:fs';
import path from 'node:path';

const port = 8095;
const origin = 'http://127.0.0.1:' + port;
let server;

test.describe.configure({ mode: 'serial' });
test.use({ baseURL: origin, serviceWorkers: 'block' });

test.beforeAll(async () => {
    test.setTimeout(120000);
    const testing = path.resolve('storage/framework/testing');
    mkdirSync(testing, {recursive: true});
    const isolated = mkdtempSync(path.join(testing, 'health-release-'));
    const database = path.join(isolated, 'health-guardian-browser.sqlite');
    closeSync(openSync(database, 'a'));
    const env = {
        ...process.env, APP_ENV: 'testing', APP_URL: origin, DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '',
        CACHE_STORE: 'array', SESSION_DRIVER: 'file', DEBUGBAR_ENABLED: 'false',
        GAME_IMAGE_BASE_URL: '', TELESCOPE_ENABLED: 'false', NIGHTWATCH_ENABLED: 'false',
        APP_CONFIG_CACHE: path.join(isolated, 'unused-config.php'),
    };
    execFileSync('php', ['tests/Browser/support/health-guardian-fixture.php', '--release-ui'], { env, stdio: 'pipe' });
    server = spawn('php', ['-S', '127.0.0.1:' + port, path.resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
        { cwd: path.resolve('public'), env, stdio: 'ignore', windowsHide: true });
    for (let i = 0; i < 60; i++) {
        try { if ((await fetch(origin + '/login')).ok) return; } catch {}
        await new Promise(resolve => setTimeout(resolve, 300));
    }
    throw Error('Isolated pre-release Tareas/Salud server did not start');
});

test.afterAll(() => server?.kill());

for (const width of [390, 768, 1440]) {
    test('estados de Tareas y Salud a ' + width + 'px', async ({ page }, testInfo) => {
        await page.setViewportSize({width, height: 900});
        await page.goto('/login');
        await page.locator('input[type=email]').fill('voice@example.test');
        await page.locator('input[type=password]').fill('browser-test-password');
        await page.locator('button[type=submit]').click();
        await page.waitForURL(url => !url.pathname.includes('/login'));

        for (const [route, card, title] of [
            ['/tasks/list?status=all', '#task-list', 'No hay tareas'],
            ['/tasks/calendar', '#unscheduled-tasks', 'No hay tareas sin fecha.'],
            ['/health', '#health-timeline', 'Aún no hay registros'],
        ]) {
            await page.goto(route);
            const empty = page.locator(card + ' [data-state=empty]');
            await expect(empty.getByRole('heading', {name: title, exact: true})).toBeVisible();
            await expect(empty.locator('.md-empty-state__icon i')).toBeVisible();
            await expect(page.locator(card + ' .md-mcard__foot')).toHaveCount(0);
        }

        await page.goto('/health/measurements');
        const badge = page.locator('.md-status-badge').filter({hasText:'Fuera de rango'});
        await expect(badge).toBeVisible();
        await expect(badge).toHaveCSS('white-space', 'nowrap');
        await expect(badge).toHaveCSS('justify-content', 'center');
        expect(await badge.evaluate(el => {
            const node = [...el.childNodes].find(n => n.nodeType === Node.TEXT_NODE && n.textContent.includes('Fuera'));
            const range = document.createRange();
            range.selectNodeContents(node);
            const text = [...range.getClientRects()].filter(r => r.width > 0 && r.height > 0);
            const badgeBox = el.getBoundingClientRect();
            return text.length === 1 && text[0].left >= badgeBox.left && text[0].right <= badgeBox.right;
        })).toBe(true);
        await page.screenshot({path:testInfo.outputPath('salud-estado-' + width + '.png')});
    });
}
