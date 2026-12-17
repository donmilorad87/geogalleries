let strings = null;

/** Translated UI string from the layout's #i18n block; `:name` placeholders are replaced like Laravel's __(). */
export function t(key, replacements = {}) {
    strings ??= JSON.parse(document.getElementById('i18n')?.textContent || '{}');
    let text = strings[key] ?? key;
    Object.entries(replacements).forEach(([name, value]) => {
        text = text.replaceAll(`:${name}`, String(value));
    });
    return text;
}
