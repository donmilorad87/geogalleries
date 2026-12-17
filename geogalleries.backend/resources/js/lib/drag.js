const START_THRESHOLD_PX = 6;

/**
 * Pointer drag tracking shared by OwlCarousel and Fancybox (mouse, pen and touch through Pointer Events).
 * A drag starts only after START_THRESHOLD_PX of movement, so plain clicks/taps stay clicks; the click that ends
 * a real drag is swallowed. `axis: 'x'` ignores mostly-vertical gestures so the page can still scroll.
 * Handlers: onStart(), onMove({dx, dy}), onEnd({dx, dy, vx, vy}) — velocities in px/ms.
 */
export function trackDrag(element, { axis = 'both', onStart = () => {}, onMove = () => {}, onEnd = () => {}, canStart = () => true }) {
    if (!element) {
        throw new Error('trackDrag needs an element.');
    }
    let start = null;
    let dragging = false;
    let swallowClick = false;

    element.addEventListener('pointerdown', (event) => {
        if (event.button !== 0 || !canStart(event)) {
            return;
        }
        start = { x: event.clientX, y: event.clientY, time: performance.now(), id: event.pointerId };
        dragging = false;
    });

    element.addEventListener('pointermove', (event) => {
        if (!start || event.pointerId !== start.id) {
            return;
        }
        const dx = event.clientX - start.x;
        const dy = event.clientY - start.y;
        if (!dragging) {
            if (Math.hypot(dx, dy) < START_THRESHOLD_PX) {
                return;
            }
            if (axis === 'x' && Math.abs(dy) > Math.abs(dx)) {
                start = null; // vertical gesture: leave it to the page scroll
                return;
            }
            dragging = true;
            element.setPointerCapture(event.pointerId);
            element.classList.add('is-dragging');
            onStart();
        }
        event.preventDefault();
        onMove({ dx, dy });
    });

    const finish = (event) => {
        if (!start || event.pointerId !== start.id) {
            return;
        }
        if (dragging) {
            const elapsed = Math.max(1, performance.now() - start.time);
            const dx = event.clientX - start.x;
            const dy = event.clientY - start.y;
            element.classList.remove('is-dragging');
            swallowClick = event.type === 'pointerup';
            setTimeout(() => { swallowClick = false; }, 0); // the click (if any) is dispatched before this runs
            onEnd({ dx, dy, vx: dx / elapsed, vy: dy / elapsed });
        }
        start = null;
        dragging = false;
    };
    element.addEventListener('pointerup', finish);
    element.addEventListener('pointercancel', finish);

    // The click fired right after a drag must not open a photo or press a button.
    element.addEventListener('click', (event) => {
        if (swallowClick) {
            event.preventDefault();
            event.stopPropagation();
            swallowClick = false;
        }
    }, true);
    // Browsers start a native image drag on mousedown+move; it would steal the pointer.
    element.addEventListener('dragstart', (event) => event.preventDefault());
}
