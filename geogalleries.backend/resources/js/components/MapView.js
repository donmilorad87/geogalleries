import { el } from '../lib/dom.js';
import { t } from '../lib/i18n.js';

const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
export const DEFAULT_CENTER = [44.0, 20.9]; // Serbia
const MARKER_SIZE = 18;

let leaflet = null;

/**
 * Leaflet, Leaflet.markercluster and their CSS are fetched only on pages that show a map (own Vite chunks).
 * markercluster is a UMD build that extends the global `L`, so Leaflet is exposed on window first.
 */
function loadLeaflet() {
    leaflet ??= Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')])
        .then(([module]) => {
            window.L = module.default ?? module;
            return Promise.all([import('leaflet.markercluster'), import('leaflet.markercluster/dist/MarkerCluster.css')]);
        })
        .then(() => window.L);
    return leaflet;
}

/**
 * Thin wrapper over a Leaflet map with OpenStreetMap tiles. Markers are CSS dots (divIcon, no image assets),
 * grouped by Leaflet.markercluster unless `cluster: false`. Tooltip/popup content is always a DOM node built with
 * textContent, never an HTML string: names are user input.
 */
export class MapView {
    static async create(container, { center = DEFAULT_CENTER, zoom = 7, scrollWheelZoom = false, cluster = true } = {}) {
        if (!container) {
            throw new Error('MapView needs a container element.');
        }
        return new MapView(await loadLeaflet(), container, { center, zoom, scrollWheelZoom, cluster });
    }

    constructor(L, container, { center, zoom, scrollWheelZoom, cluster }) {
        this.L = L;
        this.map = L.map(container, { scrollWheelZoom }).setView(center, zoom);
        this.map.attributionControl.setPrefix(false); // only the data credit OpenStreetMap's licence requires
        L.tileLayer(TILE_URL, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(this.map);
        this.addFullscreenControl();
        this.layer = cluster
            ? L.markerClusterGroup({
                maxClusterRadius: 50,
                showCoverageOnHover: false,
                iconCreateFunction: (group) => L.divIcon({
                    html: `<span>${Number(group.getChildCount())}</span>`, // a number only, never user text
                    className: 'map-cluster',
                    iconSize: L.point(40, 40),
                }),
            })
            : L.layerGroup();
        this.layer.addTo(this.map);
    }

    /**
     * Full-screen toggle under the zoom buttons. Uses the Fullscreen API; where it is missing (iPhone Safari)
     * the map is pinned over the viewport with CSS instead.
     */
    addFullscreenControl() {
        const container = this.map.getContainer();
        const button = el('button', { className: 'map-fullscreen', attrs: { type: 'button', 'aria-pressed': 'false', 'aria-label': t('fullscreen'), title: t('fullscreen') } });
        const Control = this.L.Control.extend({
            options: { position: 'topleft' },
            onAdd: () => {
                const bar = el('div', { className: 'leaflet-bar leaflet-control' }, [button]);
                this.L.DomEvent.disableClickPropagation(bar);
                return bar;
            },
        });
        new Control().addTo(this.map);

        const sync = (active) => {
            button.setAttribute('aria-pressed', String(active));
            button.setAttribute('aria-label', active ? t('exitFullscreen') : t('fullscreen'));
            button.title = button.getAttribute('aria-label');
            this.map.invalidateSize();
        };
        button.addEventListener('click', () => {
            if (!container.requestFullscreen) {
                sync(container.classList.toggle('map--pseudo-fullscreen'));
                return;
            }
            const request = document.fullscreenElement === container ? document.exitFullscreen() : container.requestFullscreen();
            request.catch((error) => console.warn('Map fullscreen failed', error));
        });
        document.addEventListener('fullscreenchange', () => sync(document.fullscreenElement === container));
    }

    clear() {
        this.layer.clearLayers();
    }

    icon(active, venue = false) {
        return this.L.divIcon({
            className: `map-marker${active ? ' map-marker--active' : ''}${venue ? ' map-marker--venue' : ''}`,
            iconSize: [MARKER_SIZE, MARKER_SIZE],
        });
    }

    /** Adds a marker; options: {title, active, venue (square restaurant/stay marker), popup (Node), onClick}. Returns the Leaflet marker. */
    addMarker(lat, lng, { title = '', active = false, venue = false, popup = null, onClick = null } = {}) {
        const marker = this.L.marker([lat, lng], { icon: this.icon(active, venue), title, alt: title, keyboard: true });
        if (title) {
            marker.bindTooltip(el('span', { text: title }));
        }
        if (popup) {
            marker.bindPopup(popup);
        }
        if (onClick) {
            marker.on('click', onClick);
        }
        this.layer.addLayer(marker);
        return marker;
    }

    setActive(marker, active) {
        marker.setIcon(this.icon(active));
        marker.setZIndexOffset(active ? 1000 : 0);
    }

    /** Pans to a marker, opening its cluster (zoom or spiderfy) when it is hidden inside one. */
    reveal(marker) {
        if (typeof this.layer.zoomToShowLayer === 'function') {
            this.layer.zoomToShowLayer(marker);
        } else {
            this.map.panTo(marker.getLatLng());
        }
    }

    fit(points, maxZoom = 14) {
        if (points.length === 1) {
            this.map.setView(points[0], maxZoom);
        } else if (points.length > 1) {
            this.map.fitBounds(points, { padding: [24, 24], maxZoom });
        }
    }

    panTo(lat, lng) {
        this.map.panTo([lat, lng]);
    }

    onClick(handler) {
        this.map.on('click', (event) => handler(event.latlng.lat, event.latlng.lng));
    }

    /** Call after the container changed size or became visible (e.g. a dialog opened). */
    refresh() {
        this.map.invalidateSize();
    }
}
