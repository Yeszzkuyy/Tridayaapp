import path from 'node:path';
import { test } from '@playwright/test';

test.use({ headless: true });

test('login otomatis lalu simpan sesi ke tests/e2e/auth.json', async ({ page, context }) => {
    test.setTimeout(60_000);

    const email = process.env.E2E_EMAIL;
    const password = process.env.E2E_PASSWORD;

    if (!email || !password) {
        throw new Error('E2E_EMAIL dan E2E_PASSWORD wajib diisi di environment.');
    }

    const authFile = path.resolve('tests/e2e/auth.json');

    await page.goto('http://127.0.0.1:8000/login');

    await page.locator('#email').fill(email);
    await page.locator('#password').fill(password);
    await page.locator('form button[type="submit"]').click();

    await page.waitForURL((url) => url.pathname.startsWith('/dashboard'), {
        timeout: 30_000,
    });

    await page.waitForLoadState('domcontentloaded');
    await page.waitForTimeout(1000);

    await context.storageState({ path: authFile });

    console.log(`\n>>> Sesi tersimpan di: ${authFile}`);
});
