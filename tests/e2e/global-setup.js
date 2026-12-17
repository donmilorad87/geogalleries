import { mkdir, writeFile } from 'node:fs/promises';
import { chromium } from '@playwright/test';

/**
 * Accepts the cookie banner once and saves the browser state (the server-signed consent cookie), so the other specs
 * are not covered by the banner. tests/e2e/gdpr.spec.js uses a clean state to test the banner itself.
 */
export default async function globalSetup(config) {
    const { baseURL, launchOptions, ignoreHTTPSErrors } = config.projects[0].use;
    await mkdir('test-results', { recursive: true });
    const browser = await chromium.launch(launchOptions);
    const page = await browser.newPage({ baseURL, ignoreHTTPSErrors });
    await page.goto('/');
    await page.locator('[data-gdpr-banner] [data-gdpr-action="accept_all"]').click();
    await page.waitForFunction('document.cookie.includes("gdpr_consent=")'); // runs in the browser
    // Only the consent cookie: a shared session cookie would make every test share one login/locale.
    const state = await page.context().storageState();
    state.cookies = state.cookies.filter((cookie) => cookie.name === 'gdpr_consent');
    state.origins = []; // no localStorage either (accepting saves the theme)
    await writeFile('test-results/.consent-state.json', JSON.stringify(state));
    await browser.close();
}
