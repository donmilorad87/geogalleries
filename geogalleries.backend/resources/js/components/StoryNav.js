import { el } from '../lib/dom.js';
import { t } from '../lib/i18n.js';

/**
 * Previous/next arrows over the viewer's story photo. Each arrow carries the neighbouring gallery's name, shown on
 * hover/focus (and read as its accessible name); an arrow is hidden when there is no gallery in that direction.
 */
export class StoryNav {
    constructor(root, { onPrev, onNext }) {
        if (!root || typeof onPrev !== 'function' || typeof onNext !== 'function') {
            throw new Error('StoryNav needs a root and onPrev/onNext callbacks.');
        }
        this.prev = this.button('prev', onPrev);
        this.next = this.button('next', onNext);
        root.append(this.prev, this.next);
        this.update(null, null);
    }

    button(direction, onClick) {
        const name = el('span', { className: 'story-nav__name', attrs: { 'aria-hidden': 'true' } });
        const button = el('button', { className: `owl__nav owl__nav--${direction} story-nav story-nav--${direction}`, attrs: { type: 'button' } }, [
            el('span', { className: 'owl__arrow', attrs: { 'aria-hidden': 'true' } }), name,
        ]);
        button.addEventListener('click', onClick);
        return Object.assign(button, { nameNode: name, labelKey: direction === 'prev' ? 'previousGallery' : 'nextGallery' });
    }

    /** prev/next: {title} of the neighbouring galleries, or null at either end. */
    update(prev, next) {
        for (const [button, neighbour] of [[this.prev, prev], [this.next, next]]) {
            button.hidden = !neighbour;
            button.nameNode.textContent = neighbour?.title ?? '';
            button.setAttribute('aria-label', neighbour ? t(button.labelKey, { title: neighbour.title }) : '');
        }
    }
}
