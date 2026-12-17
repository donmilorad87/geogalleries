/** Error thrown for any non-2xx response; carries the HTTP status and Laravel's JSON message/errors. */
export class HttpError extends Error {
    constructor(status, message, errors = null) {
        super(message);
        this.name = 'HttpError';
        this.status = status;
        this.errors = errors;
    }
}

/** Same-origin JSON client: session cookie + X-CSRF-TOKEN from the layout's meta tag. */
export class Http {
    constructor(baseUrl = '') {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (!meta) {
            throw new Error('Missing <meta name="csrf-token"> in the layout.');
        }
        this.csrfToken = meta.content;
        this.baseUrl = baseUrl;
    }

    get(path, query = null) {
        const search = query ? `?${new URLSearchParams(query)}` : '';
        return this.request('GET', `${path}${search}`);
    }

    async request(method, path, body = null) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrfToken };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
        }
        const response = await fetch(`${this.baseUrl}${path}`, {
            method,
            headers,
            credentials: 'same-origin',
            body: body === null ? null : JSON.stringify(body),
        });
        return this.parse(response);
    }

    async parse(response) {
        if (response.status === 204) {
            return null;
        }
        const payload = await response.json().catch(() => null);
        if (!response.ok) {
            const message = payload?.message || `Request failed (${response.status}).`;
            throw new HttpError(response.status, message, payload?.errors ?? null);
        }
        return payload;
    }
}
