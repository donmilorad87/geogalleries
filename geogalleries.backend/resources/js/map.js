import { el } from './lib/dom.js';
import { Http } from './lib/http.js';
import { t } from './lib/i18n.js';
import { MapView } from './components/MapView.js';

/** The big map: every place of every published gallery, with a popup linking to its gallery. */
class BigMap {
    constructor(root, status) {
        if (!root?.dataset.source || !status) {
            throw new Error('BigMap needs [data-big-map][data-source] and a status element.');
        }
        this.root = root;
        this.status = status;
    }

    async start() {
        this.status.textContent = t('loading');
        try {
            const [view, places] = await Promise.all([
                MapView.create(this.root, { scrollWheelZoom: true }),
                new Http().get(this.root.dataset.source),
            ]);
            places.forEach((place) => view.addMarker(place.lat, place.lng, { title: place.name, popup: BigMap.popup(place) }));
            view.fit(places.map((place) => [place.lat, place.lng]), 12);
            this.status.textContent = '';
        } catch (error) {
            console.error('Big map: could not load places', error);
            this.status.textContent = t('loadFailed');
        }
    }

    static popup(place) {
        return el('div', { className: 'map-popup' }, [
            ...(place.thumb ? [el('img', { className: 'map-popup__image', attrs: { src: place.thumb, alt: '', width: '200', height: '133', loading: 'lazy' } })] : []),
            el('strong', { className: 'map-popup__title', text: place.gallery.title }),
            el('span', { className: 'map-popup__place', text: place.name }),
            el('a', { className: 'map-popup__link', text: t('openGallery'), attrs: { href: place.gallery.url } }),
        ]);
    }
}

new BigMap(document.querySelector('[data-big-map]'), document.querySelector('[data-big-map-status]')).start();
