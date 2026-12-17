import { el } from '../lib/dom.js';
import { trackDrag } from '../lib/drag.js';
import { t } from '../lib/i18n.js';
import { ImageZoom } from './ImageZoom.js';

const SLIDE_MS = 350;
const SLIDESHOW_MS = 3000;
const IDLE_MS = 3000;
const WHEEL_THROTTLE_MS = 400;
const SWIPE_PX = 50;
const SWIPE_VELOCITY = 0.3;
const CLOSE_SWIPE_PX = 120;

/**
 * fancyBox-3-style photo viewer on a native modal <dialog> (top layer, so it opens above the gallery dialog).
 *  Toolbar: ← counter →, slideshow, fullscreen, zoom, thumbnails, download, share, close.
 *  Keys:    ←/↑/PageUp previous · →/↓/PageDown next · Home/End first/last · Esc/Backspace close
 *           P or Space slideshow · F fullscreen · G thumbnails · Z zoom.
 *  Pointer: drag/swipe sideways to page, swipe up/down to close, click the photo to zoom (drag to pan),
 *           click outside the photo to close, mouse wheel pages. Loops at both ends; UI hides when idle.
 * items: [{url, thumb, width, height, credit: {author, license, source}|null}]
 */
export class Fancybox {
    constructor() {
        this.items = [];
        this.index = 0;
        this.zoom = new ImageZoom();
        this.build();
        this.bindKeys();
        this.bindPointer();
        this.bindIdle();
    }

    build() {
        this.counter = el('span', { className: 'fancybox__counter', attrs: { 'aria-live': 'polite' } });
        this.infobar = el('div', { className: 'fancybox__infobar fancybox__ui' });
        this.slots = [0, 1, 2].map(() => el('div', { className: 'fancybox__slide' }, [el('img', { className: 'fancybox__image', attrs: { alt: '', draggable: 'false' } })]));
        this.track = el('div', { className: 'fancybox__track' }, this.slots);
        this.stage = el('div', { className: 'fancybox__stage' }, [this.track]);
        this.caption = el('div', { className: 'fancybox__caption fancybox__ui' });
        this.thumbs = el('div', { className: 'fancybox__thumbs', attrs: { role: 'group', 'aria-label': t('photos') } });
        this.progress = el('div', { className: 'fancybox__progress' });
        this.toast = el('p', { className: 'fancybox__toast', attrs: { role: 'status' } });
        this.download = el('a', { className: 'fancybox__button', attrs: { download: '', 'aria-label': t('download'), title: t('download') } }, [this.icon('download')]);

        this.dialog = el('dialog', { className: 'fancybox fancybox--thumbs', attrs: { 'aria-label': t('photos') } }, [
            el('div', { className: 'fancybox__bg' }),
            this.progress, this.infobar, this.buildToolbar(), this.stage,
            this.arrow('left', t('previous'), () => this.navigate(-1)),
            this.arrow('right', t('next'), () => this.navigate(1)),
            this.caption, this.thumbs, this.toast,
        ]);
        this.dialog.addEventListener('close', () => this.cleanup());
        document.body.append(this.dialog);
    }

    buildToolbar() {
        this.toolCounter = el('span', { className: 'fancybox__toolbar-counter' });
        this.playButton = this.button('play', t('slideshow'), () => this.toggleSlideshow());
        this.fullscreenButton = this.button('fullscreen', t('fullscreen'), () => this.toggleFullscreen());
        this.thumbsButton = this.button('thumbs', t('thumbnails'), () => this.toggleThumbs());
        this.thumbsButton.setAttribute('aria-pressed', 'true');
        return el('div', { className: 'fancybox__toolbar fancybox__ui' }, [
            this.button('prev', t('previous'), () => this.navigate(-1)), this.toolCounter, this.button('next', t('next'), () => this.navigate(1)),
            this.playButton, this.fullscreenButton, this.button('zoom', t('zoom'), () => this.toggleZoomCentre()), this.thumbsButton,
            this.download, this.button('share', t('share'), () => this.share()), this.button('close', t('close'), () => this.close()),
        ]);
    }

    icon(name) {
        return el('span', { className: `fancybox__icon fancybox__icon--${name}`, attrs: { 'aria-hidden': 'true' } });
    }

    button(name, label, onClick) {
        const node = el('button', { className: 'fancybox__button', attrs: { type: 'button', 'aria-label': label, title: label } }, [this.icon(name)]);
        node.addEventListener('click', onClick);
        return node;
    }

    arrow(side, label, onClick) {
        const node = el('button', { className: `fancybox__arrow fancybox__arrow--${side} fancybox__ui`, attrs: { type: 'button', 'aria-label': label } }, [this.icon(side === 'left' ? 'prev' : 'next')]);
        node.addEventListener('click', onClick);
        return node;
    }

    /** title: shown in the caption next to each photo's credit. */
    open(items, index = 0, { title = '' } = {}) {
        if (!Array.isArray(items) || items.length === 0) {
            return;
        }
        this.items = items;
        this.title = title;
        this.index = this.wrap(index);
        this.dialog.classList.toggle('fancybox--single', items.length === 1);
        this.renderThumbs();
        if (!this.dialog.open) {
            this.dialog.showModal();
        }
        this.render();
        this.wake();
    }

    close() {
        if (this.dialog.open) {
            this.dialog.close();
        }
    }

    cleanup() {
        this.stopSlideshow();
        this.zoom.reset();
        clearTimeout(this.idleTimer);
        if (document.fullscreenElement === this.dialog) {
            document.exitFullscreen().catch((error) => console.warn('exitFullscreen failed', error));
        }
    }

    wrap(index) {
        const total = this.items.length;
        return ((index % total) + total) % total;
    }

    get width() {
        return this.stage.clientWidth;
    }

    /** Fills the three slots (previous, current, next) and parks the track on the middle one. */
    render() {
        this.slots.forEach((slot, offset) => {
            const item = this.items[this.wrap(this.index + offset - 1)];
            const image = slot.firstElementChild;
            image.src = item.url;
            image.width = item.width;
            image.height = item.height;
            image.alt = offset === 1 ? this.altText() : '';
            image.style.transform = '';
            image.classList.remove('is-zoomed');
        });
        this.setTrack(0, 0, false);
        this.updateUi();
    }

    altText() {
        return `${this.title} — ${t('photoOf', { current: this.index + 1, total: this.items.length })}`;
    }

    setTrack(dx, dy, animate) {
        this.track.style.transition = animate ? `transform ${SLIDE_MS}ms ease` : 'none';
        this.track.style.transform = `translate3d(${dx - this.width}px, ${dy}px, 0)`;
    }

    navigate(step) {
        if (this.animating || this.items.length < 2) {
            return;
        }
        this.zoom.reset();
        this.animating = true;
        this.setTrack(-step * this.width, 0, true);
        setTimeout(() => {
            this.index = this.wrap(this.index + step);
            this.render();
            this.animating = false;
        }, SLIDE_MS);
    }

    goTo(index) {
        const step = this.wrap(index) - this.index;
        if (step === 0) {
            return;
        }
        if (Math.abs(step) === 1) {
            this.navigate(step);
            return;
        }
        this.zoom.reset();
        this.index = this.wrap(index);
        this.render();
    }

    updateUi() {
        const text = t('counter', { current: this.index + 1, total: this.items.length });
        this.counter.textContent = text;
        this.toolCounter.textContent = text;
        this.infobar.replaceChildren(this.counter);
        const item = this.items[this.index];
        this.download.href = item.url;
        this.renderCaption(item);
        [...this.thumbs.children].forEach((thumb, i) => {
            thumb.setAttribute('aria-current', String(i === this.index));
            if (i === this.index) {
                thumb.scrollIntoView({ block: 'nearest', inline: 'center' });
            }
        });
        new Image().src = this.items[this.wrap(this.index + 1)].url; // preload ahead of the user
    }

    renderCaption(item) {
        const parts = [el('strong', { className: 'fancybox__caption-title', text: this.title })];
        if (item.credit) {
            parts.push(el('span', { className: 'fancybox__credit' }, [
                document.createTextNode(`${t('photoBy')} ${item.credit.author} · ${item.credit.license} · `),
                el('a', { text: 'Wikimedia Commons', attrs: { href: item.credit.source, target: '_blank', rel: 'noopener' } }),
            ]));
        }
        this.caption.replaceChildren(...parts);
    }

    renderThumbs() {
        this.thumbs.replaceChildren(...this.items.map((item, i) => {
            const thumb = el('button', { className: 'fancybox__thumb', attrs: { type: 'button', 'aria-label': t('photoOf', { current: i + 1, total: this.items.length }) } }, [
                el('img', { attrs: { src: item.thumb, alt: '', loading: 'lazy', draggable: 'false' } }),
            ]);
            thumb.addEventListener('click', () => this.goTo(i));
            return thumb;
        }));
    }

    currentImage() {
        return this.slots[1].firstElementChild;
    }

    toggleZoomCentre() {
        const rect = this.currentImage().getBoundingClientRect();
        this.zoom.toggle(this.currentImage(), rect.left + rect.width / 2, rect.top + rect.height / 2);
    }

    toggleSlideshow() {
        if (this.slideshowTimer) {
            this.stopSlideshow();
            return;
        }
        this.playButton.setAttribute('aria-pressed', 'true');
        this.dialog.classList.add('fancybox--playing');
        const tick = () => {
            this.progress.style.animation = 'none';
            void this.progress.offsetWidth; // restart the CSS progress animation
            this.progress.style.animation = `fancybox-progress ${SLIDESHOW_MS}ms linear`;
            this.slideshowTimer = setTimeout(() => { this.navigate(1); tick(); }, SLIDESHOW_MS);
        };
        tick();
    }

    stopSlideshow() {
        clearTimeout(this.slideshowTimer);
        this.slideshowTimer = null;
        this.playButton.setAttribute('aria-pressed', 'false');
        this.dialog.classList.remove('fancybox--playing');
        this.progress.style.animation = 'none';
    }

    toggleFullscreen() {
        const request = document.fullscreenElement ? document.exitFullscreen() : this.dialog.requestFullscreen?.();
        Promise.resolve(request).catch((error) => console.warn('Fullscreen not available', error));
    }

    toggleThumbs() {
        if (this.thumbs.contains(document.activeElement)) {
            this.thumbsButton.focus(); // keep focus inside the dialog when the strip disappears
        }
        const shown = this.dialog.classList.toggle('fancybox--thumbs');
        this.thumbsButton.setAttribute('aria-pressed', String(shown));
    }

    async share() {
        const url = new URL(this.items[this.index].url, location.href).href;
        try {
            if (navigator.share) {
                await navigator.share({ title: this.title, url });
                return;
            }
            await navigator.clipboard.writeText(url);
            this.notify(t('linkCopied'));
        } catch (error) {
            if (error?.name !== 'AbortError') {
                console.warn('Share failed', error);
                this.notify(url);
            }
        }
    }

    notify(message) {
        this.toast.textContent = message;
        this.toast.classList.add('is-visible');
        clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => this.toast.classList.remove('is-visible'), 2500);
    }

    bindKeys() {
        const actions = {
            ArrowLeft: () => this.navigate(-1), ArrowUp: () => this.navigate(-1), PageUp: () => this.navigate(-1),
            ArrowRight: () => this.navigate(1), ArrowDown: () => this.navigate(1), PageDown: () => this.navigate(1),
            Home: () => this.goTo(0), End: () => this.goTo(this.items.length - 1),
            Backspace: () => this.close(), p: () => this.toggleSlideshow(), ' ': () => this.toggleSlideshow(),
            f: () => this.toggleFullscreen(), g: () => this.toggleThumbs(), z: () => this.toggleZoomCentre(),
        };
        // On document, not the dialog: hiding the thumbnails can drop focus to <body>, keys must still work.
        document.addEventListener('keydown', (event) => {
            if (!this.dialog.open) {
                return;
            }
            const action = actions[event.key.length === 1 ? event.key.toLowerCase() : event.key];
            if (!action || event.ctrlKey || event.metaKey || event.altKey) {
                return; // Esc is handled natively by <dialog>
            }
            if (event.key === ' ' && event.target.closest('button, a')) {
                return; // Space activates the focused button
            }
            event.preventDefault();
            this.wake();
            action();
        });
    }

    bindPointer() {
        this.bindStageDrag();
        this.stage.addEventListener('click', (event) => {
            if (event.target.classList.contains('fancybox__image')) {
                this.zoom.toggle(event.target, event.clientX, event.clientY);
            } else if (!this.zoom.active) {
                this.close(); // click beside the photo
            }
        });
        let lastWheel = 0;
        this.stage.addEventListener('wheel', (event) => {
            event.preventDefault();
            const delta = Math.abs(event.deltaY) > Math.abs(event.deltaX) ? event.deltaY : event.deltaX;
            if (this.zoom.active || Math.abs(delta) < 4 || performance.now() - lastWheel < WHEEL_THROTTLE_MS) {
                return;
            }
            lastWheel = performance.now();
            this.navigate(delta > 0 ? 1 : -1);
        }, { passive: false });
    }

    bindStageDrag() {
        let mode = null;
        trackDrag(this.stage, {
            onStart: () => {
                mode = null;
                if (this.zoom.active) {
                    this.zoom.startPan();
                }
            },
            onMove: ({ dx, dy }) => {
                if (this.zoom.active) {
                    this.zoom.pan(dx, dy);
                    return;
                }
                mode ??= Math.abs(dx) >= Math.abs(dy) ? 'page' : 'close';
                if (mode === 'page') {
                    this.setTrack(dx, 0, false);
                } else {
                    this.setTrack(0, dy, false);
                    this.dialog.style.setProperty('--fancybox-fade', String(Math.max(0.2, 1 - Math.abs(dy) / 400)));
                }
            },
            onEnd: ({ dx, dy, vx, vy }) => this.endDrag(mode, { dx, dy, vx, vy }),
        });
    }

    endDrag(mode, { dx, dy, vx, vy }) {
        this.dialog.style.removeProperty('--fancybox-fade');
        if (this.zoom.active || mode === null) {
            return;
        }
        if (mode === 'page' && (Math.abs(dx) > SWIPE_PX || Math.abs(vx) > SWIPE_VELOCITY) && this.items.length > 1) {
            this.animating = false;
            this.navigate(dx < 0 ? 1 : -1);
        } else if (mode === 'close' && (Math.abs(dy) > CLOSE_SWIPE_PX || Math.abs(vy) > 0.6)) {
            this.close();
        } else {
            this.setTrack(0, 0, true);
        }
    }

    /** Toolbar, arrows and caption fade out after IDLE_MS without mouse movement (fancyBox's idleTime). */
    bindIdle() {
        this.dialog.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'mouse') {
                this.wake();
            }
        });
    }

    wake() {
        this.dialog.classList.remove('is-idle');
        clearTimeout(this.idleTimer);
        this.idleTimer = setTimeout(() => this.dialog.classList.add('is-idle'), IDLE_MS);
    }
}
