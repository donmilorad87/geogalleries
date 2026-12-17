import { test, expect } from '@playwright/test';
import { logInAdmin } from './helpers.js';

test('register shows validation errors for an invalid submission', async ({ page }) => {
    await page.goto('/register');
    await page.locator('[name="username"]').fill('demo');
    await page.locator('[name="email"]').fill('demo@example.com');
    await page.locator('[name="password"]').fill('Password1!');
    await page.locator('[name="password_confirmation"]').fill('Different1!');
    await page.getByRole('main').getByRole('button', { name: 'Register' }).click();

    await expect(page).toHaveURL(/\/register$/);
    await expect(page.locator('.field__error').first()).toBeVisible();
    await expect(page.locator('[name="email"]')).toHaveValue('demo@example.com');
});

test('the admin portal has its own login, and the admin works on the site galleries as Geo Galleries', async ({ page }) => {
    await page.goto('/adminportal');
    await expect(page).toHaveURL(/\/adminportal\/login$/); // not the site's login
    await expect(page.locator('.site-header')).toHaveCount(0);

    await logInAdmin(page);
    await page.goto('/dashboard'); // the owner pages, as the "Geo Galleries" site account
    await expect(page.getByRole('link', { name: 'Reka Temštica' })).toBeVisible();
    await expect(page.getByRole('navigation', { name: 'Main' }).getByRole('button', { name: 'Log out' })).toHaveCount(0);

    await page.getByRole('link', { name: 'Admin', exact: true }).click();
    await page.getByRole('button', { name: 'Log out' }).click();
    await expect(page).toHaveURL(/\/adminportal\/login$/);
});

test('admin accounts and the site account cannot sign in to the site', async ({ page }) => {
    await page.goto('/login');
    await page.locator('[name="login"]').fill('admin');
    await page.locator('[name="password"]').fill('Password1!');
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByText('These credentials do not match our records.')).toBeVisible();
});

test('the language dropdown switches between English, Serbian, French and Spanish', async ({ page }) => {
    await page.goto('/');
    const choose = async (name) => {
        await page.locator('.lang-menu__toggle').click();
        await page.getByRole('button', { name }).click();
    };
    await choose('Srpski');
    await expect(page.locator('html')).toHaveAttribute('lang', 'sr');
    await expect(page.getByRole('navigation').getByRole('link', { name: 'Galerije' })).toBeVisible();
    await choose('Français');
    await expect(page.getByRole('navigation').getByRole('link', { name: 'Carte' })).toBeVisible();
    await choose('Español');
    await expect(page.getByRole('navigation').getByRole('link', { name: 'Mapa' })).toBeVisible();
    await expect(page.locator('.lang-menu__toggle img')).toHaveAttribute('src', /flags\/es\.webp$/);
    await choose('English');
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
});

test('dark/light theme switch is remembered across pages', async ({ page }) => {
    await page.emulateMedia({ colorScheme: 'dark' });
    await page.goto('/');
    const html = page.locator('html');
    await expect(html).toHaveAttribute('data-theme', 'dark');

    await page.getByRole('button', { name: 'Switch to light theme' }).click();
    await expect(html).toHaveAttribute('data-theme', 'light');
    await page.goto('/map');
    await expect(html).toHaveAttribute('data-theme', 'light');

    await page.getByRole('button', { name: 'Switch to dark theme' }).click();
    await expect(html).toHaveAttribute('data-theme', 'dark');
});

test.describe('before the cookie banner is answered', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    test('the theme switch works on the page but is not stored without consent', async ({ page }) => {
        await page.emulateMedia({ colorScheme: 'dark' });
        await page.goto('/');
        await page.getByRole('button', { name: 'Switch to light theme' }).click({ force: true }); // banner may cover it
        await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');
        expect(await page.evaluate(() => localStorage.getItem('theme'))).toBeNull();
        await page.reload();
        await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark'); // back to the OS setting
    });
});

test('each language has its own addresses: switching keeps the page, links and hreflang follow', async ({ page }) => {
    await page.goto('/geo-galleries');
    await page.locator('.gallery-card').first().getByRole('link', { name: 'View gallery' }).click();
    await expect(page).toHaveURL(/\/geo-galleries\/[^/]+$/);
    const slug = page.url().split('/').pop();

    await page.locator('.lang-menu__toggle').click();
    await page.getByRole('button', { name: 'Srpski' }).click();
    await expect(page).toHaveURL(new RegExp(`/geo-galerije/${slug}$`));
    await expect(page.locator('.site-header__brand')).toHaveText('Geo Galerije');
    await expect(page.locator('link[rel="alternate"][hreflang="fr"]')).toHaveAttribute('href', new RegExp(`/geo-galeries/${slug}$`));
    await expect(page.getByRole('navigation').getByRole('link', { name: 'Mapa', exact: false }).first()).toHaveAttribute('href', /\/karta$/);

    await page.locator('.lang-menu__toggle').click();
    await page.getByRole('button', { name: 'English' }).click();
    await expect(page).toHaveURL(new RegExp(`/geo-galleries/${slug}$`));
});
