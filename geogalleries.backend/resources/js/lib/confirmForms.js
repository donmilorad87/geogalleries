/** Destructive forms ask first: <form data-confirm="Delete …?">. */
export function confirmForms(root = document) {
    root.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (form && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
}
