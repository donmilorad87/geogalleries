import { test, expect } from '@playwright/test';
import { logIn } from './helpers.js';

test.describe('cookie banner (fresh visitor)', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    test('reject all hides the banner, stores a signed choice, and the dialog re-opens from the footer', async ({ page }) => {
        await page.goto('/');
        const banner = page.locator('[data-gdpr-banner]');
        await expect(banner).toBeVisible();
        await banner.locator('[data-gdpr-action="reject_all"]').click();
        await expect(banner).toBeHidden();
        await expect.poll(async () => (await page.context().cookies()).some((c) => c.name === 'gdpr_consent')).toBe(true);

        await page.reload();
        await expect(banner).toBeHidden(); // the server trusts the signed cookie
        await page.locator('.site-footer__link-button').click(); // footer link (the floating button opens it too)
        await expect(page.locator('dialog[open]')).toBeVisible();
    });
});

test('the privacy area shows my data and offers the export and account deletion', async ({ page }) => {
    await logIn(page, 'voter');
    await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Privacy', exact: true }).click();
    await expect(page).toHaveURL(/\/privacy$/);
    const sections = page.getByRole('navigation', { name: 'Privacy sections' });
    await sections.getByRole('link', { name: 'Download my data' }).click();
    await expect(page.locator('#download').getByRole('link', { name: 'Download my data' })).toBeVisible();
    await sections.getByRole('link', { name: 'Delete my account' }).click();
    await expect(page.locator('#delete').getByRole('button', { name: 'Delete my account' })).toBeVisible();
});

test('guests can open a privacy request form', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('link', { name: 'Privacy request' }).click();
    await expect(page.locator('form [name="email"]')).toBeVisible();
});
