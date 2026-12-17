import '@fontsource/varela-round/400.css'; // the site typeface (as on toni.timeflyfishing.com), self-hosted
// GDPR (blazingsun/laravel-gdpr): cookie banner, privacy area, admin helpers.
import '../../vendor/blazingsun/laravel-gdpr/resources/js/gdpr.js';
import '../../vendor/blazingsun/laravel-gdpr/resources/js/gdpr-admin.js';
import { readJson } from './lib/dom.js';
import { confirmForms } from './lib/confirmForms.js';
import { LanguageMenu } from './components/LanguageMenu.js';
import { ThemeToggle } from './components/ThemeToggle.js';

const themeButton = document.querySelector('[data-theme-toggle]');
if (themeButton) {
    new ThemeToggle(themeButton);
}
const languageMenu = document.querySelector('[data-lang-menu]');
if (languageMenu) {
    new LanguageMenu(languageMenu);
}

confirmForms(); // delete gallery/place/venue

const galleries = readJson('viewer-galleries');
const mount = document.querySelector('[data-geoviewer]');

if (galleries?.length && mount) {
    // Only the gallery page has a viewer: it (and Leaflet with it) is downloaded there alone.
    import('./components/GeoViewer.js')
        .then(({ GeoViewer }) => new GeoViewer(mount, galleries, readJson('viewer-paging')).showGallery(Number(mount.dataset.start) || 0))
        .catch((error) => console.error('Could not start the gallery viewer', error));
}
