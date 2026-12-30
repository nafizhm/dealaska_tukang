import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/Browser',
    workers: 1,
    use: { baseURL: 'http://127.0.0.1:8000', channel: 'chrome', trace: 'retain-on-failure' },
    projects: [
        { name: 'desktop', use: { viewport: { width: 1440, height: 900 } } },
        { name: 'mobile', use: { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true } },
        { name: 'small-mobile', use: { viewport: { width: 320, height: 740 }, isMobile: true, hasTouch: true } },
        { name: 'tablet', use: { viewport: { width: 768, height: 1024 } } },
    ],
    webServer: { command: 'php artisan serve --host=127.0.0.1 --port=8000 --no-reload', url: 'http://127.0.0.1:8000/login', reuseExistingServer: true, timeout: 30000 },
});
