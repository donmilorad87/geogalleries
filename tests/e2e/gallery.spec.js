import { test, expect } from '@playwright/test';
import { logIn, logInAdmin, TINY_PNG } from './helpers.js';

test('create a gallery, add a place on the map, submit, and an admin publishes it', async ({ browser }, testInfo) => {
    test.setTimeout(90_000); // two logins, a photo upload with image processing and an admin round trip
    const title = `E2E ${testInfo.project.name} ${Date.now()}-${Math.random().toString(36).slice(2, 8)}`; // unique across parallel runs
    const owner = await browser.newPage();
    await logIn(owner, 'demo');

    await owner.goto('/galleries/create');
    await owner.locator('[name="title"]').fill(title);
    await owner.locator('[name="scene"]').selectOption('mountain');
    await owner.locator('[name="accept_terms"]').check(); // the terms must be accepted for every new gallery
    await owner.getByRole('button', { name: 'Create and add places' }).click();
    await expect(owner.getByRole('heading', { level: 1 })).toHaveText(title); // the page's (visually hidden) h1

    await owner.getByRole('link', { name: 'Add a place' }).click();
    await owner.locator('[name="name"]').fill('Summit');
    await owner.locator('.place-form__map.leaflet-container').click(); // sets latitude/longitude
    await expect(owner.locator('[name="latitude"]')).not.toHaveValue('');
    await owner.locator('[name="facts[0][label]"]').fill('Trail');
    await owner.locator('[name="facts[0][value]"]').fill('Red');
    await owner.locator('#images').setInputFiles({ name: 'summit.png', mimeType: 'image/png', buffer: TINY_PNG });
    await owner.getByRole('button', { name: 'Add place' }).click();

    await expect(owner.getByText('Place added.')).toBeVisible();
    await owner.getByRole('button', { name: 'Submit for review' }).click();
    await expect(owner.locator('.badge')).toHaveText('Waiting for review');

    const admin = await browser.newPage();
    await logInAdmin(admin);
    await admin.locator('.row-list__item', { hasText: title }).getByRole('button', { name: 'Publish' }).click();
    await expect(admin.getByText('Gallery published.')).toBeVisible();

    await owner.goto('/');
    await expect(owner.getByRole('link', { name: title })).toBeVisible();

    // Clean up: only the seeded real galleries stay in the database.
    owner.on('dialog', (dialog) => dialog.accept()); // the delete form asks for confirmation
    await owner.getByRole('link', { name: title }).click();
    await owner.goto(owner.url().replace(/\/geo-galleries\/([^/]+)$/, '/galleries/$1/edit'));
    await owner.getByRole('button', { name: 'Delete gallery' }).click();
    await expect(owner.getByText('Gallery deleted.')).toBeVisible();
    await expect(owner.getByRole('link', { name: title })).toHaveCount(0);
});
