import { expect } from '@playwright/test';

/** Seeded accounts (geogalleries.backend/database/seeders/DatabaseSeeder.php), all with password Password1!. */
export async function logIn(page, username) {
    await page.goto('/login');
    await page.locator('[name="login"]').fill(username);
    await page.locator('[name="password"]').fill('Password1!');
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

/** The admin portal's own login (separate admin accounts; seeded admin / Password1!). */
export async function logInAdmin(page) {
    await page.goto('/adminportal/login');
    await page.locator('[name="login"]').fill('admin');
    await page.locator('[name="password"]').fill('Password1!');
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).toHaveURL(/\/adminportal$/);
}

// 1×1 PNG: the smallest real image the server's GD pipeline accepts.
export const TINY_PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');
