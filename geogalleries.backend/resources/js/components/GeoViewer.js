import { el } from '../lib/dom.js';
import { Http } from '../lib/http.js';
import { t } from '../lib/i18n.js';
import { Fancybox } from './Fancybox.js';
import { MapView } from './MapView.js';
import { OwlCarousel } from './OwlCarousel.js';
import { photoCredits } from '../lib/photoCredits.js';
import { StoryNav } from './StoryNav.js';
import { VenueList } from './VenueList.js';

/**
 * The geo-gallery viewer, laid out like the reference (toni.timeflyfishing.com geogals):
 *   title → story carousel (one big photo per geo gallery) → gallery description →
 *   place strip (landscape with the place's round photo + info card) → place photo carousel → where to eat and stay → map.
 * Every carousel is draggable; a photo opens the Fancybox viewer; map markers select places.
 * galleries: [{slug, title, cover, image, api, url, data?}] — `data` (the API payload) is used instead of fetching.
 * paging (optional): {page, last_page, total, per_page, api} — the story holds one page; the arrows load the neighbouring page at its edges.
 */
export class GeoViewer {
    constructor(root, galleries, paging = null) {
        if (!root || !Array.isArray(galleries) || galleries.length === 0) {
            throw new Error('GeoViewer needs a root element and at least one gallery.');
        }
        this.root = root;
        this.galleries = galleries;
        this.cache = new Map(galleries.filter((gallery) => gallery.data).map((gallery) => [gallery.slug, gallery.data]));
        this.http = new Http();
        this.fancybox = new Fancybox();
        this.request = 0;
        this.paging = paging;
        this.build();
    }

    build() {
        this.title = el('h2', { className: 'geo-viewer__title', attrs: { 'aria-live': 'polite' } });
        this.status = el('p', { className: 'geo-viewer__status', attrs: { role: 'status' } });
        this.description = el('div', { className: 'geo-viewer__description' });
        this.author = el('p', { className: 'geo-viewer__author' });
        this.mapBox = el('div', { className: 'geo-viewer__map', attrs: { role: 'region', 'aria-label': t('map') } });
        this.credits = el('section', { className: 'geo-viewer__credits', attrs: { 'aria-label': t('photoCredits') } });
        this.venues = new VenueList();
        const storyBox = el('div');
        const stripBox = el('div');
        const photosBox = el('div');
        this.root.replaceChildren(el('div', { className: 'geo-viewer' }, [
            this.title, storyBox, this.status, this.description, stripBox, photosBox, this.author, this.venues.root, this.mapBox, this.credits,
        ]));

        // Only previous/next arrows that name the neighbouring gallery: no dots, no numbered pages.
        this.story = new OwlCarousel(storyBox, { label: t('galleries'), nav: false, className: 'owl--story', onChange: (i) => this.showGallery(i) });
        this.storyNav = new StoryNav(storyBox, { onPrev: () => this.step(-1), onNext: () => this.step(1) });
        this.strip = new OwlCarousel(stripBox, { label: t('places'), className: 'owl--strip', onChange: (i) => this.showPlace(i) });
        this.photos = new OwlCarousel(photosBox, { label: t('photos'), items: { 0: 2, 560: 3, 760: 4 }, margin: 6, className: 'owl--photos' });
        this.story.render(this.galleries, (gallery) => this.storySlide(gallery));
    }

    storySlide(gallery) {
        const src = gallery.image ?? gallery.data?.places[0]?.images[0]?.url ?? gallery.cover;
        return el('figure', { className: 'geo-story' }, [
            src ? el('img', { className: 'geo-story__image', attrs: { src, alt: gallery.title, loading: 'lazy', draggable: 'false' } })
                : el('div', { className: 'geo-story__image geo-story__image--empty' }),
        ]);
    }

    async showGallery(index) {
        const gallery = this.galleries[index];
        if (!gallery) {
            return;
        }
        const request = ++this.request; // a slower earlier fetch must not overwrite a newer choice
        this.story.to(index, { silent: true });
        this.storyNav.update(null, null); // the neighbours' names arrive with the gallery data
        this.title.textContent = gallery.title;
        this.status.textContent = this.cache.has(gallery.slug) ? '' : t('loading');

        let data;
        try {
            data = await this.load(gallery);
            this.map ??= await MapView.create(this.mapBox);
        } catch (error) {
            console.error('GeoViewer: could not load gallery', gallery.api, error);
            if (request === this.request) {
                this.status.textContent = t('loadFailed');
            }
            return;
        }
        if (request === this.request) {
            this.status.textContent = '';
            this.renderGallery(data);
            this.syncAddress(gallery);
        }
    }

    /** The address bar and tab title follow the gallery on screen, so a copied link opens the same gallery. */
    syncAddress(gallery) {
        if (gallery.url && new URL(gallery.url, location.href).pathname !== location.pathname) {
            history.replaceState(null, '', gallery.url);
        }
        const site = document.title.split(' · ').pop();
        document.title = `${gallery.title} · ${site}`;
    }

    /**
     * The gallery one step away, for the arrow's name: from the loaded story when it is there (a competition's
     * entries, or the current page); past a page edge the server's neighbour in story order; else none.
     */
    neighbour(direction, remote) {
        const loaded = this.galleries[this.story.index + direction];
        if (loaded) {
            return { title: loaded.title };
        }
        const morePages = this.paging && (direction < 0 ? this.paging.page > 1 : this.paging.page < this.paging.last_page);
        return morePages ? remote : null;
    }

    /** One gallery back or forward; past the loaded page's edge, loads the neighbouring page. */
    async step(direction) {
        if (this.stepping) {
            return;
        }
        this.stepping = true;
        try {
            const target = this.story.index + direction;
            if (target >= 0 && target < this.galleries.length) {
                await this.showGallery(target);
            } else if (this.paging) {
                // The gallery the arrow named, found by slug: a gallery published meanwhile may have shifted the pages.
                const named = (direction < 0 ? this.data?.prev : this.data?.next)?.slug;
                await this.loadStoryPage(this.paging.page + direction, direction < 0 ? 'last' : 'first', named);
            }
        } catch (error) {
            console.error('GeoViewer: could not move to the neighbouring gallery', error); // loadStoryPage showed the message
        } finally {
            this.stepping = false;
        }
    }

    /** Replaces the story with another page of galleries (api.galleries.index) and opens its first or last gallery. */
    async loadStoryPage(page, at = 'first', slug = null) {
        this.status.textContent = t('loading');
        let response;
        try {
            response = await this.http.get(this.paging.api, { page });
        } catch (error) {
            console.error('GeoViewer: could not load story page', page, error);
            this.status.textContent = t('loadFailed');
            throw error;
        }
        // The API clamps out-of-range pages: trust the page it actually returned.
        Object.assign(this.paging, { page: response.page, total: response.total, last_page: response.last_page });
        this.galleries = response.galleries;
        this.story.render(this.galleries, (gallery) => this.storySlide(gallery));
        const found = slug ? this.galleries.findIndex((gallery) => gallery.slug === slug) : -1;
        await this.showGallery(found >= 0 ? found : (at === 'last' ? this.galleries.length - 1 : 0));
    }

    async load(gallery) {
        if (!this.cache.has(gallery.slug)) {
            this.cache.set(gallery.slug, await this.http.get(gallery.api));
        }
        return this.cache.get(gallery.slug);
    }

    /** "© author, licence" per photographer, each photo linked to its Commons page (CC BY attribution). */
    renderCredits(places) {
        const credits = photoCredits(places);
        this.credits.hidden = credits.length === 0;
        this.credits.replaceChildren(
            el('h3', { className: 'geo-viewer__credits-title', text: t('photoCredits') }),
            el('ul', { className: 'geo-viewer__credits-list' }, credits.map(({ author, license, sources }) => el('li', {}, [
                document.createTextNode(`© ${author} · ${license} · `),
                ...sources.flatMap((source, index) => [
                    ...(index ? [document.createTextNode(', ')] : []),
                    source.startsWith('https://')
                        ? el('a', { text: String(index + 1), attrs: { href: source, target: '_blank', rel: 'noopener', 'aria-label': t('photoSource', { number: index + 1, author }) } })
                        : document.createTextNode(String(index + 1)),
                ]),
            ]))),
        );
    }

    renderGallery(data) {
        this.data = data;
        const paragraphs = (data.description ?? '').split(/\n\s*\n/).map((text) => text.trim()).filter(Boolean);
        this.description.replaceChildren(...paragraphs.map((text) => el('p', { text })));
        this.author.textContent = t('by', { author: data.author });
        this.storyNav.update(this.neighbour(-1, data.prev), this.neighbour(1, data.next));
        this.renderCredits(data.places);
        this.venues.render(data.venues);
        this.strip.render(data.places, (place, index) => this.stripSlide(place, index, data.places.length));

        this.map.refresh();
        this.map.clear();
        this.markers = data.places.map((place, index) => this.map.addMarker(place.lat, place.lng, {
            title: place.name,
            onClick: () => this.showPlace(index),
        }));
        const venues = (data.venues ?? []).filter((venue) => venue.lat !== null && venue.lng !== null);
        venues.forEach((venue) => this.map.addMarker(venue.lat, venue.lng, { title: `${venue.typeLabel}: ${venue.name}`, venue: true }));
        this.map.fit([...data.places, ...venues].map((point) => [point.lat, point.lng]), 13);
        this.showPlace(0, { reveal: false });
    }

    /**
     * One place: full-width landscape (the gallery's scene) with the place's round photo travelling along it and
     * the info card pinned to the bottom. Every slide has the same fixed height, so changing place never shifts.
     */
    stripSlide(place, index, total) {
        const progress = total > 1 ? index / (total - 1) : 0.5;
        const bubble = place.images[0]
            ? el('img', { className: 'geo-strip__bubble', attrs: { src: place.images[0].thumb, alt: '', draggable: 'false', loading: 'lazy' } })
            : el('span', { className: 'geo-strip__bubble geo-strip__bubble--empty' });
        bubble.style.setProperty('--progress', String(progress));
        const scene = this.data.scene || 'river'; // validated server-side against GeoGallery::SCENES

        return el('article', { className: `geo-strip geo-strip--${scene}` }, [
            el('div', { className: 'geo-strip__scene', attrs: { 'aria-hidden': 'true' } }),
            bubble,
            el('div', { className: 'geo-strip__card' }, [
                el('h3', { className: 'geo-strip__title', text: `${this.data.title} — ${place.name}` }),
                el('ul', { className: 'geo-strip__facts' }, this.facts(place).map(([label, value]) => el('li', {}, [
                    el('span', { className: 'geo-strip__label', text: `${label}: ` }), document.createTextNode(value),
                ]))),
                ...(place.description ? [el('p', { className: 'geo-strip__description', text: place.description })] : []),
            ]),
        ]);
    }

    facts(place) {
        const rows = [[t('latitude'), place.lat.toFixed(6)], [t('longitude'), place.lng.toFixed(6)]];
        if (place.altitude !== null) {
            rows.push([t('altitude'), `~${place.altitude} m`]);
        }
        return rows.concat(place.facts.map((fact) => [fact.label, fact.value]));
    }

    showPlace(index, { reveal = true } = {}) {
        const place = this.data?.places[index];
        if (!place) {
            return;
        }
        this.strip.to(index, { silent: true });
        const title = `${this.data.title} — ${place.name}`;
        this.photos.render(place.images, (image, photoIndex) => {
            const button = el('button', { className: 'geo-photo', attrs: { type: 'button', 'aria-label': t('photoOf', { current: photoIndex + 1, total: place.images.length }) } }, [
                el('img', { className: 'geo-photo__image', attrs: { src: image.thumb, alt: '', loading: 'lazy', draggable: 'false', width: '480', height: '320' } }),
            ]);
            button.addEventListener('click', () => this.fancybox.open(place.images, photoIndex, { title }));
            return button;
        });
        this.markers.forEach((marker, i) => this.map.setActive(marker, i === index));
        if (reveal) {
            this.map.reveal(this.markers[index]);
        }
    }
}
