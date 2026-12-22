import { defineConfig } from '@playwright/test';

const baseURL = 'http://127.0.0.1:8080';
export default defineConfig({
    testMatch: 'smoke.spec.mjs',
    timeout: 180_000,
    use: { baseURL },
    webServer: process.env.IMAGE_SMOKE ? undefined : {
        command: 'cd .. && php -S 127.0.0.1:8080 -t . router.php',
        url: baseURL,
        stderr: 'pipe',
    },
});
