import { t } from './lib/i18n.js';
import { MapView } from './components/MapView.js';

const COORDINATE_DECIMALS = 6;

/** Click the map (or use GPS) to fill latitude/longitude; typing coordinates moves the marker. */
class LocationPicker {
    constructor(form) {
        this.container = form.querySelector('[data-location-map]');
        this.lat = form.querySelector('[data-location-lat]');
        this.lng = form.querySelector('[data-location-lng]');
        this.gpsButton = form.querySelector('[data-location-gps]');
        this.error = form.querySelector('[data-location-error]');
        if (!this.container || !this.lat || !this.lng) {
            throw new Error('LocationPicker: map container or coordinate inputs missing.');
        }
        this.marker = null;
    }

    async start() {
        const point = this.point();
        this.view = await MapView.create(this.container, { center: point ?? undefined, zoom: point ? 13 : 7, cluster: false });
        if (point) {
            this.place(...point);
        }
        this.view.onClick((lat, lng) => this.set(lat, lng));
        [this.lat, this.lng].forEach((input) => input.addEventListener('change', () => {
            const typed = this.point();
            if (typed) {
                this.place(...typed);
                this.view.panTo(...typed);
            }
        }));
        this.gpsButton?.addEventListener('click', () => this.locate());
    }

    /** Current inputs as [lat, lng], or null when empty/out of range. */
    point() {
        const lat = Number.parseFloat(this.lat.value);
        const lng = Number.parseFloat(this.lng.value);
        return Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? [lat, lng] : null;
    }

    set(lat, lng) {
        this.lat.value = lat.toFixed(COORDINATE_DECIMALS);
        this.lng.value = lng.toFixed(COORDINATE_DECIMALS);
        this.place(lat, lng);
    }

    place(lat, lng) {
        if (this.marker) {
            this.marker.setLatLng([lat, lng]);
        } else {
            this.marker = this.view.addMarker(lat, lng, { active: true });
        }
    }

    locate() {
        this.error.hidden = true;
        if (!navigator.geolocation) {
            this.showError();
            return;
        }
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                this.set(coords.latitude, coords.longitude);
                this.view.panTo(coords.latitude, coords.longitude);
            },
            (error) => {
                console.warn('Geolocation failed', error.code, error.message);
                this.showError();
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    }

    showError() {
        this.error.textContent = t('locationUnavailable');
        this.error.hidden = false;
    }
}

/** Author-defined label/value rows: add from a <template>, remove per row. */
class FactsEditor {
    constructor(form) {
        this.list = form.querySelector('[data-facts]');
        this.template = form.querySelector('[data-fact-template]');
        this.addButton = form.querySelector('[data-fact-add]');
        if (!this.list || !this.template || !this.addButton) {
            throw new Error('FactsEditor: list, template or add button missing.');
        }
        this.nextIndex = Number(this.list.dataset.nextIndex) || 0;
    }

    start() {
        this.addButton.addEventListener('click', () => this.add());
        this.list.addEventListener('click', (event) => {
            event.target.closest('[data-fact-remove]')?.closest('li')?.remove();
        });
    }

    add() {
        // The template is server-rendered markup (no user data); only the row index is substituted.
        const html = this.template.innerHTML.replaceAll('__INDEX__', String(this.nextIndex++));
        const fragment = document.createRange().createContextualFragment(html);
        this.list.append(fragment);
        this.list.lastElementChild?.querySelector('input')?.focus();
    }
}

// The server accepts at most 256 MB per request (nginx client_max_body_size / PHP post_max_size); above that the
// browser would get a bare 413/419 page and lose the whole form. Stop it here with a clear message instead.
const MAX_UPLOAD_BYTES = 240 * 1024 * 1024;

function guardUploadSize(form) {
    const input = form.querySelector('input[type="file"][name="images[]"]');
    if (!input) {
        return;
    }
    form.addEventListener('submit', (event) => {
        const total = [...input.files].reduce((sum, file) => sum + file.size, 0);
        if (total > MAX_UPLOAD_BYTES) {
            event.preventDefault();
            input.setCustomValidity(t('uploadTooLarge', { size: Math.round(total / 1048576) }));
            input.reportValidity();
        }
    });
    input.addEventListener('change', () => input.setCustomValidity(''));
}

const form = document.querySelector('.place-form');
if (form) {
    guardUploadSize(form);
    if (form.querySelector('[data-facts]')) {
        new FactsEditor(form).start(); // the venue form shares the location picker but has no custom fields
    }
    new LocationPicker(form).start().catch((error) => console.error('Location map failed to load', error));
}
