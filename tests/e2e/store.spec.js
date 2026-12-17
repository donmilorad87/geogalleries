import { test, expect } from '@playwright/test';
import { logInAdmin } from './helpers.js';

test('the photo store is in the main menu and in Serbian at /prodavnica', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Store' }).click();
    await expect(page).toHaveURL(/\/store$/);
    await expect(page.getByRole('heading', { name: 'Photo store', level: 2 })).toBeVisible();
    await page.goto('/prodavnica');
    await expect(page.getByRole('heading', { name: 'Prodavnica fotografija', level: 2 })).toBeVisible();
});

test('the admin portal is a dashboard with its own sidebar', async ({ page }) => {
    await logInAdmin(page);
    const sections = page.getByRole('navigation', { name: 'Admin sections' });
    await expect(page.getByRole('heading', { name: 'Dashboard', level: 1 })).toBeVisible();
    await expect(page.locator('.site-header')).toHaveCount(0);

    // On phones the sidebar opens from the menu button.
    const menu = page.getByRole('button', { name: 'Menu' });
    if (await menu.isVisible()) {
        await menu.click();
        await expect(menu).toHaveAttribute('aria-expanded', 'true');
    }
    await sections.getByRole('link', { name: 'Payments' }).click();
    await expect(page.getByRole('heading', { name: 'Payments', level: 1 })).toBeVisible();
    await expect(page.getByText('Payment card (bank)')).toBeVisible();
});

test('a gallery owner opens the form for a place to eat or stay', async ({ page }) => {
    await logInAdmin(page); // the seeded galleries belong to the site account the admin works as
    await page.goto('/dashboard');
    await page.getByRole('link', { name: 'Add a place to eat or stay' }).click();
    await expect(page.getByLabel('Type')).toBeVisible();
    await expect(page.getByRole('group', { name: 'Linked galleries' })).toBeVisible();
});
