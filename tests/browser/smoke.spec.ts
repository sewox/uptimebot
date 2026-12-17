import { expect, test } from '@playwright/test';
import { E2E_EMAIL, E2E_PASSWORD } from './global-setup';

test('login page rejects invalid credentials', async ({ page }) => {
    await page.goto('/login');

    await page.getByLabel(/e-posta|email/i).fill('nobody@example.com');
    await page.getByLabel(/parola|password/i).fill('wrong-password');
    await page.getByRole('button', { name: /giriş yap|log in|sign in/i }).click();

    await expect(page).toHaveURL(/\/login$/);
    await expect(
        page.locator('.text-rose-600').first(),
    ).toBeVisible();
});

test('user can log in and reach the dashboard', async ({ page }) => {
    await page.goto('/login');

    await page.getByLabel(/e-posta|email/i).fill(E2E_EMAIL);
    await page.getByLabel(/parola|password/i).fill(E2E_PASSWORD);
    await page.getByRole('button', { name: /giriş yap|log in|sign in/i }).click();

    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(
        page.getByRole('heading', { name: /genel bakış|overview/i }).first(),
    ).toBeVisible();
});

test('monitors page shows grouping toggle', async ({ page }) => {
    await page.goto('/login');

    await page.getByLabel(/e-posta|email/i).fill(E2E_EMAIL);
    await page.getByLabel(/parola|password/i).fill(E2E_PASSWORD);
    await page.getByRole('button', { name: /giriş yap|log in|sign in/i }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto('/monitors');

    await expect(
        page.getByRole('button', { name: /projeye göre grupla|group by project/i }),
    ).toBeVisible();
});

test('containers page renders heading', async ({ page }) => {
    await page.goto('/login');

    await page.getByLabel(/e-posta|email/i).fill(E2E_EMAIL);
    await page.getByLabel(/parola|password/i).fill(E2E_PASSWORD);
    await page.getByRole('button', { name: /giriş yap|log in|sign in/i }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto('/containers');

    await expect(
        page.getByRole('heading', { name: /containerlar|containers/i }).first(),
    ).toBeVisible();
});

test('public status page renders', async ({ page }) => {
    await page.goto('/status/e2e');

    await expect(page.getByText('E2E Durumu').first()).toBeVisible();
});
