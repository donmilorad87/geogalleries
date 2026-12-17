/**
 * Dark/light theme switch. The theme lives on <html data-theme>, set before first paint by the inline script in
 * layouts/app.blade.php; this button flips it. The choice is remembered in localStorage only with consent for the
 * "theme" service (GDPR package, category preferences); without it the switch lasts for this page only.
 */
export class ThemeToggle {
    constructor(button) {
        if (!button?.dataset.labelLight || !button.dataset.labelDark) {
            throw new Error('ThemeToggle needs a button with data-label-light and data-label-dark.');
        }
        this.button = button;
        this.root = document.documentElement;
        button.addEventListener('click', () => this.set(this.current === 'dark' ? 'light' : 'dark'));
        document.addEventListener('gdpr:consent', () => this.remember()); // consent given → save; withdrawn → forget
        this.render();
    }

    get current() {
        return this.root.dataset.theme === 'light' ? 'light' : 'dark';
    }

    set(theme) {
        this.root.dataset.theme = theme;
        this.remember();
        this.render();
    }

    remember() {
        try {
            if (window.gdprConsent?.has('theme') === true) {
                localStorage.setItem('theme', this.current);
            } else {
                localStorage.removeItem('theme');
            }
        } catch (error) {
            console.warn('Theme choice not saved (storage unavailable)', error); // still applies to this page
        }
    }

    render() {
        const label = this.current === 'dark' ? this.button.dataset.labelLight : this.button.dataset.labelDark;
        this.button.setAttribute('aria-label', label);
        this.button.title = label;
        this.button.setAttribute('aria-pressed', String(this.current === 'light'));
    }
}
