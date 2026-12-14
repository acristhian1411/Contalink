import { defineConfig, devices } from '@playwright/test';

const BASE_URL = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8001';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 2 : 0,
    workers: process.env.CI ? 1 : undefined,
    reporter: process.env.CI ? [['github'], ['html', { open: 'never' }]] : [['list']],
    timeout: 30_000,
    expect: { timeout: 10_000 },

    use: {
        baseURL: BASE_URL,
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
        locale: 'es-ES',
    },

    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],

    webServer: [
        {
            // public/hot hace que @vite sirva los assets desde el dev server de Vite,
            // asi que se borra para que la app use el manifest de public/build.
            // El build va encadenado al servidor porque npm run build borra
            // public/build antes de regenerarlo: si el servidor arrancara antes,
            // las peticiones fallarian con "Vite manifest not found".
            command:
                'rm -f public/hot && npm run build && php artisan serve --env=e2e --host=127.0.0.1 --port=8001',
            url: BASE_URL,
            timeout: 180_000,
            reuseExistingServer: !process.env.CI,
            stdout: 'ignore',
            stderr: 'pipe',
        },
    ],
});
