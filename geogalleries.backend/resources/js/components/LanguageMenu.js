/** Closes the <details> language dropdown on Escape or a click outside it (the opening is native). */
export class LanguageMenu {
    constructor(details) {
        if (!details) {
            throw new Error('LanguageMenu needs its <details> element.');
        }
        this.details = details;
        document.addEventListener('click', (event) => {
            if (details.open && !details.contains(event.target)) {
                details.open = false;
            }
        });
        details.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && details.open) {
                details.open = false;
                details.querySelector('summary')?.focus();
            }
        });
    }
}
