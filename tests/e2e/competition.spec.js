import { test, expect } from '@playwright/test';
import { logIn } from './helpers.js';

test('a logged-in user votes once in an open competition', async ({ page }) => {
    await logIn(page, 'voter');
    await page.goto('/competitions');
    await page.getByRole('link', { name: 'Najlepša reka 2026' }).click();

    const vote = page.getByRole('button', { name: 'Vote for Reka Visočica' });
    // desktop and mobile projects share the database: whichever runs second finds the vote already cast.
    if (await vote.isVisible()) {
        await vote.click();
    }
    await expect(page.getByText('Your vote')).toBeVisible();
    await expect(page.getByRole('button', { name: /^Vote for/ })).toHaveCount(0);
});

test('guests are asked to log in to vote', async ({ page }) => {
    await page.goto('/competitions');
    await page.getByRole('link', { name: 'Najlepša reka 2026' }).click();
    await expect(page.getByRole('link', { name: 'Log in to vote.' })).toBeVisible();
});

test('a gallery opened from a competition browses only that competition', async ({ page }) => {
    await page.goto('/competitions');
    await page.getByRole('link', { name: 'Najlepša reka 2026' }).click();
    const entries = await page.locator('.gallery-card__title').allTextContents();
    await page.locator('.gallery-card').first().getByRole('link', { name: 'View gallery' }).click();
    await expect(page).toHaveURL(/\/competitions\/\d+\/geo-galleries\/[^/]+$/);
    await expect(page.locator('.geo-inline .owl--story .owl__item')).toHaveCount(entries.length);

    const next = page.getByRole('button', { name: /^Next gallery: / });
    await expect(next).toBeVisible();
    const name = (await next.locator('.story-nav__name').textContent()).trim();
    expect(entries.map((title) => title.trim())).toContain(name);
    await next.click();
    await expect(page.locator('.geo-viewer__title')).toHaveText(name);
    await expect(page).toHaveURL(/\/competitions\/\d+\/geo-galleries\/[^/]+$/); // still inside the competition
});
