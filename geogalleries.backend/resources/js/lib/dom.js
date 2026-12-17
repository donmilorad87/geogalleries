/**
 * Builds an element without ever parsing HTML: text goes through textContent,
 * so untrusted strings (gallery titles, place names) are always inert.
 */
export function el(tag, { className = '', text = null, attrs = {} } = {}, children = []) {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }
    if (text !== null) {
        node.textContent = text;
    }
    Object.entries(attrs).forEach(([name, value]) => node.setAttribute(name, value));
    node.append(...children);
    return node;
}

/** Parses a <script type="application/json" id="..."> block rendered by Blade; null when absent. */
export function readJson(id) {
    const node = document.getElementById(id);
    return node ? JSON.parse(node.textContent) : null;
}
