/** Phones and tablets: the admin sidebar slides in from the menu button; Escape or a click outside closes it. */
export class AdminSidebar {
    constructor(button, sidebar) {
        if (!button || !sidebar) {
            throw new Error('AdminSidebar needs the menu button and the sidebar.');
        }
        this.button = button;
        this.sidebar = sidebar;
        button.addEventListener('click', () => this.toggle(!this.open));
        document.addEventListener('keydown', (event) => event.key === 'Escape' && this.open && this.toggle(false, true));
        document.addEventListener('click', (event) => {
            if (this.open && !sidebar.contains(event.target) && !button.contains(event.target)) {
                this.toggle(false);
            }
        });
    }

    get open() {
        return this.button.getAttribute('aria-expanded') === 'true';
    }

    toggle(open, returnFocus = false) {
        this.button.setAttribute('aria-expanded', String(open));
        this.sidebar.classList.toggle('admin-sidebar--open', open);
        if (open) {
            this.sidebar.querySelector('a')?.focus();
        } else if (returnFocus) {
            this.button.focus();
        }
    }
}
