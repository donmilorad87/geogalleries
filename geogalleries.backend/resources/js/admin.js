import '@fontsource/varela-round/400.css';
import '../../vendor/blazingsun/laravel-gdpr/resources/js/gdpr.js';
import '../../vendor/blazingsun/laravel-gdpr/resources/js/gdpr-admin.js';
import { AdminSidebar } from './components/AdminSidebar.js';
import { ThemeToggle } from './components/ThemeToggle.js';
import { confirmForms } from './lib/confirmForms.js';

const themeButton = document.querySelector('[data-theme-toggle]');
if (themeButton) {
    new ThemeToggle(themeButton);
}
const menuButton = document.querySelector('[data-admin-menu]');
if (menuButton) {
    new AdminSidebar(menuButton, document.querySelector('[data-admin-sidebar]'));
}
confirmForms();
