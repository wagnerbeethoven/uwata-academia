import { defineConfig, devices } from '@playwright/test';
import { e2eEnv } from './tests/e2e/support.js';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    forbidOnly: Boolean(process.env.CI),
    retries: process.env.CI ? 2 : 0,
    workers: 1,
    reporter: process.env.CI ? [['html', { open: 'never' }], ['list']] : 'list',
    use: {
        baseURL: e2eEnv.APP_URL,
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
        // Sem rolagem suave: no WebKit ela reinicia a cada scrollIntoView e o elemento nunca fica estável.
        contextOptions: { reducedMotion: 'reduce' },
    },
    projects: [
        { name: 'desktop-chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'mobile-chromium', use: { ...devices['Pixel 7'] }, grep: /@smoke\b/ },
    ],
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8002 --no-reload',
        env: e2eEnv,
        reuseExistingServer: !process.env.CI,
        timeout: 120_000,
        url: e2eEnv.APP_URL,
    },
});
