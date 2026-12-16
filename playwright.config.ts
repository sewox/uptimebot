import { defineConfig } from '@playwright/test';

const port = Number(process.env.E2E_PORT ?? 18123);
const baseURL = process.env.E2E_BASE_URL ?? `http://127.0.0.1:${port}`;

export default defineConfig({
    testDir: './tests/browser',
    globalSetup: './tests/browser/global-setup.ts',
    timeout: 60_000,
    expect: {
        timeout: 10_000,
    },
    fullyParallel: false,
    reporter: 'list',
    use: {
        baseURL,
        trace: 'retain-on-failure',
    },
    webServer: process.env.E2E_BASE_URL
        ? undefined
        : {
              command: `php artisan serve --host=127.0.0.1 --port=${port}`,
              url: `${baseURL}/up`,
              reuseExistingServer: false,
              timeout: 120_000,
          },
});
