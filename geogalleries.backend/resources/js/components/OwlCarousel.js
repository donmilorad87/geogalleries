import { el } from '../lib/dom.js';
import { trackDrag } from '../lib/drag.js';
import { t } from '../lib/i18n.js';

const EDGE_RESISTANCE = 0.3;
const FLICK_VELOCITY = 0.35; // px/ms: a quick flick moves at least one item
const TRANSITION = 'transform 0.35s cubic-bezier(0.25, 0.8, 0.25, 1)';

/**
 * Owl Carousel-style slider in vanilla JS: transform-based stage, mouse and touch dragging with edge resistance
 * and flick, snapping to items, prev/next nav, page dots, responsive item counts and keyboard arrows.
 *   items:  {minWidthPx: itemsPerView}, e.g. {0: 2, 600: 3, 900: 4} (measured on the carousel's own width)
 *   onChange(index): called when the first visible item changes
 */
export class OwlCarousel {
    constructor(root, { label, items = { 0: 1 }, margin = 0, nav = true, dots = false, className = '', onChange = () => {} }) {
        if (!root || !label) {
            throw new Error('OwlCarousel needs a root element and an accessible label.');
        }
        Object.assign(this, { root, items, margin, onChange, index: 0, perView: 1, count: 0, step: 0 });
        root.classList.add('owl', ...className.split(' ').filter(Boolean));
        root.setAttribute('role', 'region');
        root.setAttribute('aria-roledescription', 'carousel');
        root.setAttribute('aria-label', label);

        this.stage = el('div', { className: 'owl__stage' });
        this.outer = el('div', { className: 'owl__stage-outer' }, [this.stage]);
        this.prevButton = this.navButton('owl__nav owl__nav--prev', t('previous'), () => this.to(this.index - 1));
        this.nextButton = this.navButton('owl__nav owl__nav--next', t('next'), () => this.to(this.index + 1));
        this.dots = dots ? el('div', { className: 'owl__dots' }) : null;
        root.replaceChildren(this.outer, ...(nav ? [this.prevButton, this.nextButton] : []), ...(this.dots ? [this.dots] : []));

        this.bindDrag();
        root.addEventListener('keydown', (event) => this.onKey(event));
        new ResizeObserver(() => this.layout()).observe(this.outer);
    }

    navButton(className, label, onClick) {
        const button = el('button', { className, attrs: { type: 'button', 'aria-label': label } }, [el('span', { className: 'owl__arrow', attrs: { 'aria-hidden': 'true' } })]);
        button.addEventListener('click', onClick);
        return button;
    }

    /** Replaces the items: renderItem(item, index) returns the item's content element. */
    render(list, renderItem) {
        this.count = list.length;
        this.stage.replaceChildren(...list.map((item, index) => el('div', { className: 'owl__item' }, [renderItem(item, index)])));
        this.index = 0;
        this.layout();
    }

    layout() {
        const width = this.outer.clientWidth;
        if (!width) {
            return; // hidden (closed dialog): ResizeObserver calls again once visible
        }
        const breakpoint = Object.keys(this.items).map(Number).filter((min) => width >= min).sort((a, b) => b - a)[0] ?? 0;
        this.perView = Math.max(1, this.items[breakpoint]);
        const itemWidth = (width - this.margin * (this.perView - 1)) / this.perView;
        this.step = itemWidth + this.margin;
        [...this.stage.children].forEach((item) => {
            item.style.width = `${itemWidth}px`;
            item.style.marginRight = `${this.margin}px`;
        });
        this.renderDots();
        this.to(this.index, { animate: false, silent: true });
    }

    get maxIndex() {
        return Math.max(0, this.count - this.perView);
    }

    /** Moves so that item `index` is the first visible one (clamped). */
    to(index, { animate = true, silent = false } = {}) {
        const target = Math.min(Math.max(0, index), this.maxIndex);
        const changed = target !== this.index;
        this.index = target;
        this.translate(-target * this.step, animate);
        this.prevButton.disabled = target === 0;
        this.nextButton.disabled = target === this.maxIndex;
        this.root.classList.toggle('owl--static', this.maxIndex === 0);
        [...(this.dots?.children ?? [])].forEach((dot, page) => dot.setAttribute('aria-current', String(page === this.pageOf(target))));
        if (changed && !silent) {
            this.onChange(target);
        }
    }

    translate(x, animate) {
        this.stage.style.transition = animate ? TRANSITION : 'none';
        this.stage.style.transform = `translate3d(${x}px, 0, 0)`;
    }

    bindDrag() {
        let origin = 0;
        trackDrag(this.outer, {
            axis: 'x',
            canStart: () => this.maxIndex > 0,
            onStart: () => { origin = -this.index * this.step; },
            onMove: ({ dx }) => {
                const min = -this.maxIndex * this.step;
                let x = origin + dx;
                if (x > 0 || x < min) {
                    x = x > 0 ? x * EDGE_RESISTANCE : min + (x - min) * EDGE_RESISTANCE; // rubber band past the ends
                }
                this.translate(x, false);
            },
            onEnd: ({ dx, vx }) => {
                const moved = -dx / this.step;
                let target = Math.round(this.index + moved);
                if (Math.abs(vx) > FLICK_VELOCITY && target === this.index) {
                    target += vx < 0 ? 1 : -1;
                }
                this.to(target);
            },
        });
    }

    onKey(event) {
        if (event.target.closest('input, textarea, select')) {
            return;
        }
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            this.to(this.index + (event.key === 'ArrowRight' ? 1 : -1));
        }
    }

    pageOf(index) {
        return Math.ceil(index / this.perView);
    }

    renderDots() {
        if (!this.dots) {
            return;
        }
        const pages = Math.ceil(this.count / this.perView);
        this.dots.hidden = pages < 2;
        this.dots.replaceChildren(...Array.from({ length: pages }, (_, page) => {
            const dot = el('button', { className: 'owl__dot', attrs: { type: 'button', 'aria-label': `${page + 1} / ${pages}` } });
            dot.addEventListener('click', () => this.to(page * this.perView));
            return dot;
        }));
    }
}
