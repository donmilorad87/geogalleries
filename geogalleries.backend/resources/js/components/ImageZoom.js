const MIN_ZOOM = 2;
const MAX_ZOOM = 4;

/** Click-to-zoom with panning for one <img> inside a clipping stage (used by Fancybox). */
export class ImageZoom {
    constructor() {
        this.reset();
    }

    get active() {
        return this.image !== null;
    }

    /** Zooms in towards the clicked point, or back out when already zoomed. */
    toggle(image, clientX, clientY) {
        if (this.active) {
            this.reset();
            return;
        }
        if (!image?.clientWidth) {
            return;
        }
        const rect = image.getBoundingClientRect();
        const scale = Math.min(MAX_ZOOM, Math.max(MIN_ZOOM, image.naturalWidth / rect.width));
        this.image = image;
        this.scale = scale;
        // Keep the clicked point under the cursor: offset from the centre, scaled.
        this.x = (rect.left + rect.width / 2 - clientX) * (scale - 1);
        this.y = (rect.top + rect.height / 2 - clientY) * (scale - 1);
        this.clamp();
        this.apply(true);
    }

    startPan() {
        this.origin = { x: this.x, y: this.y };
    }

    pan(dx, dy) {
        this.x = this.origin.x + dx;
        this.y = this.origin.y + dy;
        this.clamp();
        this.apply(false);
    }

    clamp() {
        const stage = this.image.parentElement.getBoundingClientRect();
        const limitX = Math.max(0, (this.image.clientWidth * this.scale - stage.width) / 2);
        const limitY = Math.max(0, (this.image.clientHeight * this.scale - stage.height) / 2);
        this.x = Math.min(limitX, Math.max(-limitX, this.x));
        this.y = Math.min(limitY, Math.max(-limitY, this.y));
    }

    apply(animate) {
        this.image.style.transition = animate ? 'transform 0.3s ease' : 'none';
        this.image.style.transform = `translate(${this.x}px, ${this.y}px) scale(${this.scale})`;
        this.image.classList.add('is-zoomed');
    }

    reset() {
        if (this.image) {
            this.image.style.transition = 'transform 0.3s ease';
            this.image.style.transform = '';
            this.image.classList.remove('is-zoomed');
        }
        this.image = null;
        this.scale = 1;
        this.x = 0;
        this.y = 0;
    }
}
