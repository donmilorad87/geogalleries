import { test, expect } from '@playwright/test';

test('home page lists published galleries with guest navigation', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Geo Galleries'); // SEO h1, visually hidden
    const nav = page.getByRole('navigation', { name: 'Main' });
    await expect(nav.getByRole('link', { name: 'Map' })).toHaveAttribute('href', /\/map$/);
    await expect(nav.getByRole('link', { name: 'Log in' })).toHaveAttribute('href', /\/login$/);
    await expect(page.getByRole('link', { name: 'Reka Visočica' })).toBeVisible();
});

/** Drags horizontally across an element with the mouse (Owl-style carousels follow the pointer). */
async function drag(page, locator, dx) {
    await locator.scrollIntoViewIfNeeded();
    const box = await locator.boundingBox();
    const y = box.y + box.height / 2;
    const x = box.x + box.width / 2;
    await page.mouse.move(x, y);
    await page.mouse.down();
    for (let step = 1; step <= 8; step++) {
        await page.mouse.move(x + (dx * step) / 8, y);
    }
    await page.mouse.up();
}

test('the geo viewer: story, description, draggable place strip, photos and clustered map', async ({ page }) => {
    test.setTimeout(90_000); // map + clusters + gesture retries; slow under parallel load
    await page.goto('/');
    await page.locator('.gallery-card', { hasText: 'Reka Temštica' }).getByRole('link', { name: 'View gallery' }).click();

    // Opens on the gallery's own page, not in a popup.
    await expect(page).toHaveURL(/\/geo-galleries\/reka-temstica-\d+$/);
    const viewer = page.locator('.geo-inline');
    await expect(viewer).toBeVisible();
    await expect(viewer.getByRole('heading', { level: 2 })).toHaveText('Reka Temštica');
    await expect(viewer.locator('.geo-viewer__description p').first()).toContainText('Staroj planini');
    await expect(viewer.locator('.leaflet-container')).toBeVisible();
    await expect(viewer.locator('.map-marker, .map-cluster').first()).toBeVisible();

    const strip = viewer.getByRole('region', { name: 'Places' });
    await expect(strip.locator('.geo-strip--river').first()).toBeVisible(); // the gallery's landscape scene
    const before = await strip.boundingBox();
    await expect(strip.locator('.geo-strip__title').first()).toHaveText('Reka Temštica — Kanjon Temštice');
    // 70 % of a slide: past half, so it snaps forward whatever the drag speed (a slow drag under half snaps back, as
    // in Owl). Retried in case the first synthetic drag lands while the strip is still scrolling into view.
    const stripWidth = (await strip.locator('.owl__stage-outer').boundingBox()).width;
    await expect(async () => {
        await drag(page, strip.locator('.owl__stage-outer'), -0.7 * stripWidth);
        await expect(strip.locator('.owl__stage')).toHaveAttribute('style', /translate3d\(-/, { timeout: 1500 });
    }).toPass({ timeout: 45_000 });
    await strip.getByRole('button', { name: 'Next' }).click();
    expect((await strip.boundingBox()).height).toBe(before.height); // fixed height: no layout shift
    await expect(viewer.getByRole('region', { name: 'Photos' }).getByRole('button', { name: 'Photo 1 of 4' })).toBeVisible();

    // The story carousel switches geo galleries.
    await viewer.getByRole('button', { name: /^Next gallery: / }).click();
    await expect(viewer.getByRole('heading', { level: 2 })).not.toHaveText('Reka Temštica');
    await expect(page).not.toHaveURL(/reka-temstica/); // the address follows the gallery on screen
});

test('the gallery page moves with previous/next arrows that name the neighbouring gallery, across all galleries', async ({ page }) => {
    await page.goto('/');
    await page.locator('.gallery-card', { hasText: 'Reka Temštica' }).getByRole('link', { name: 'View gallery' }).click();
    const viewer = page.locator('.geo-inline');
    const title = viewer.getByRole('heading', { level: 2 });
    await expect(viewer.locator('.pager')).toHaveCount(0); // no numbered pagination
    await expect(viewer.locator('.owl--story .owl__item')).toHaveCount(12); // one batch, the rest loaded on demand

    const next = viewer.getByRole('button', { name: /^Next gallery: / });
    await next.hover();
    const nextName = (await next.locator('.story-nav__name').textContent()).trim();
    await expect(next.locator('.story-nav__name')).toBeVisible(); // the name shows on hover
    await next.click();
    await expect(title).toHaveText(nextName);
    await expect(page).not.toHaveURL(/reka-temstica/); // the address follows the gallery on screen

    // Walk past the end of the loaded batch: the arrow keeps working. The arrows hide while a gallery loads and come
    // back with its neighbours' names, so each name is read only once the arrow is visible again.
    const nameOf = async (arrow) => {
        await expect(arrow).toBeVisible();
        return (await arrow.locator('.story-nav__name').textContent()).trim();
    };
    for (let step = 0; step < 13; step += 1) {
        const name = await nameOf(next);
        await next.click();
        await expect(title).toHaveText(name);
    }
    const prev = viewer.getByRole('button', { name: /^Previous gallery: / });
    const prevName = await nameOf(prev);
    await prev.click();
    await expect(title).toHaveText(prevName);
});

test('fancybox: toolbar, keyboard commands, loop, thumbnails, slideshow, zoom and credits', async ({ page }) => {
    await page.goto('/');
    await page.locator('.gallery-card', { hasText: 'Reka Temštica' }).getByRole('link', { name: 'View gallery' }).click();
    const viewer = page.locator('.geo-inline');
    await viewer.getByRole('region', { name: 'Photos' }).getByRole('button', { name: 'Photo 1 of 4' }).click();

    const box = page.locator('dialog.fancybox');
    const counter = box.locator('.fancybox__toolbar-counter');
    await expect(box).toBeVisible();
    await expect(counter).toHaveText('1 / 4');
    await expect(box.locator('.fancybox__caption')).toContainText('Wikimedia Commons');
    await expect(box.locator('.fancybox__credit')).toContainText('CC BY-SA');

    await page.keyboard.press('ArrowRight');
    await expect(counter).toHaveText('2 / 4');
    await page.keyboard.press('End');
    await expect(counter).toHaveText('4 / 4');
    await page.keyboard.press('ArrowRight'); // loops
    await expect(counter).toHaveText('1 / 4');
    await box.getByRole('button', { name: 'Previous' }).first().click();
    await expect(counter).toHaveText('4 / 4');

    await box.locator('.fancybox__thumb').nth(1).click();
    await expect(counter).toHaveText('2 / 4');
    await page.keyboard.press('g');
    await expect(box).not.toHaveClass(/fancybox--thumbs/);
    await page.keyboard.press('g');
    await expect(box).toHaveClass(/fancybox--thumbs/);

    await page.keyboard.press('p');
    await expect(box.getByRole('button', { name: 'Slideshow' })).toHaveAttribute('aria-pressed', 'true');
    await page.keyboard.press('p');
    await expect(box.getByRole('button', { name: 'Slideshow' })).toHaveAttribute('aria-pressed', 'false');

    await box.getByRole('button', { name: 'Zoom' }).click();
    await expect(box.locator('.fancybox__image.is-zoomed')).toHaveCount(1);
    await box.getByRole('button', { name: 'Zoom' }).click();
    await expect(box.locator('.fancybox__image.is-zoomed')).toHaveCount(0);
    await expect(box.locator('a[download]')).toHaveAttribute('href', /\/storage\/galleries\/.+\.webp$/);

    await page.keyboard.press('Escape');
    await expect(box).toBeHidden();
    await expect(viewer).toBeVisible();
});

test('the big map shows every published place', async ({ page }) => {
    await page.goto('/map');
    await expect(page.locator('.leaflet-container')).toBeVisible({ timeout: 15_000 }); // Leaflet is lazy-loaded
    // ~150 seeded places across the Balkans: nearby places are clustered; each click zooms in and splits one.
    await expect(page.locator('.map-cluster').first()).toBeVisible();
    await expect(async () => {
        if (!(await page.locator('.map-marker').first().isVisible())) {
            await page.locator('.map-cluster').first().click();
        }
        await expect(page.locator('.map-marker').first()).toBeVisible({ timeout: 1_500 });
    }).toPass({ timeout: 30_000 });

    await expect(page.locator('.leaflet-control-attribution')).toContainText('OpenStreetMap');
    await expect(page.locator('.leaflet-control-attribution')).not.toContainText('Leaflet');
    const fullscreen = page.getByRole('button', { name: 'Full screen' });
    await fullscreen.click();
    await expect(page.getByRole('button', { name: 'Exit full screen' })).toHaveAttribute('aria-pressed', 'true');
    await page.getByRole('button', { name: 'Exit full screen' }).click();
    await expect(page.getByRole('button', { name: 'Full screen' })).toHaveAttribute('aria-pressed', 'false');
});

test('an unknown gallery returns 404', async ({ page }) => {
    const response = await page.goto('/galleries/no-such-gallery-1');
    expect(response?.status()).toBe(404);
});

test('a gallery page credits every photographer with a link to the photo', async ({ page }) => {
    await page.goto('/');
    // A seeded gallery: galleries other tests publish meanwhile have uncredited test photos.
    await page.locator('.gallery-card', { hasText: 'Reka Temštica' }).getByRole('link', { name: 'View gallery' }).click();
    const credits = page.getByRole('region', { name: 'Photo credits' });
    await expect(credits.getByRole('heading', { name: 'Photo credits' })).toBeVisible({ timeout: 15_000 });
    await expect(credits.locator('li').first()).toContainText(/© .+ · (CC|Public domain)/);
    await expect(credits.getByRole('link').first()).toHaveAttribute('href', /^https:\/\/commons\.wikimedia\.org\//);
});
