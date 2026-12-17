import { el } from '../lib/dom.js';
import { t } from '../lib/i18n.js';

/** "Where to eat and stay": the restaurants and places to stay the author linked to the gallery. */
export class VenueList {
    constructor() {
        this.root = el('section', { className: 'venues', attrs: { 'aria-label': t('venues') } });
        this.root.hidden = true;
    }

    /** venues: [{type, typeLabel, name, description, address, phone, website, thumb}] (Venue::toViewerArray) */
    render(venues = []) {
        this.root.hidden = venues.length === 0;
        this.root.replaceChildren(
            el('h3', { className: 'venues__title', text: t('venues') }),
            el('ul', { className: 'venues__list' }, venues.map((venue) => this.item(venue))),
        );
    }

    item(venue) {
        const details = [venue.address, venue.phone].filter(Boolean).join(' · ');
        return el('li', { className: `venues__item venues__item--${venue.type}` }, [
            venue.thumb
                ? el('img', { className: 'venues__image', attrs: { src: venue.thumb, alt: '', loading: 'lazy', width: '160', height: '107' } })
                : el('span', { className: 'venues__image venues__image--empty', attrs: { 'aria-hidden': 'true' } }),
            el('div', { className: 'venues__body' }, [
                el('span', { className: 'venues__type', text: venue.typeLabel }),
                el('h4', { className: 'venues__name', text: venue.name }),
                ...(venue.description ? [el('p', { className: 'venues__description', text: venue.description })] : []),
                ...(details ? [el('p', { className: 'venues__details', text: details })] : []),
                // Validated server-side as an http(s) URL; opened without referrer access to this page.
                ...(venue.website ? [el('a', { className: 'venues__link', text: t('website'), attrs: { href: venue.website, target: '_blank', rel: 'noopener nofollow ugc' } })] : []),
            ]),
        ]);
    }
}
