(() => {
    const root = document.querySelector('[data-professional-values]');
    if (!root) return;
    const viewport = root.querySelector('[data-values-viewport]');
    const track = root.querySelector('[data-values-track]');
    const group = root.querySelector('[data-values-group]');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let width = 0, frame = 0, previous = 0, hover = false, focus = false, manual = false, dragging = false, visible = true, start = null, position = 0;
    const paused = () => reduced.matches || document.hidden || !visible || focus || manual || dragging;
    function tick(time) {
        frame = 0;
        if (paused() || !width) return;
        const elapsed = previous ? Math.min(time - previous, 60) : 0;
        previous = time;
        position = (position + elapsed * (hover ? 0.0875 : 0.025)) % width;
        viewport.scrollLeft = position;
        frame = requestAnimationFrame(tick);
    }
    function update() {
        cancelAnimationFrame(frame); frame = 0; previous = 0;position = viewport.scrollLeft;
        if (!paused() && width) frame = requestAnimationFrame(tick);
    }
    function build() {
        track.querySelectorAll('[data-values-clone]').forEach(el => el.remove());
        width = group.getBoundingClientRect().width;
        if (width && !reduced.matches) {
            const copies = Math.ceil(viewport.clientWidth / width) + 1;
            for (let i = 0; i < copies; i++) {
                const clone = group.cloneNode(true);
                clone.removeAttribute('data-values-group');clone.setAttribute('data-values-clone', '');clone.setAttribute('aria-hidden', 'true');clone.setAttribute('inert', '');
                track.append(clone);
            }
            viewport.scrollLeft %= width;
        }
        update();
    }
    viewport.addEventListener('pointerenter', event => { if (event.pointerType === 'mouse') { hover = true; update(); } });
    viewport.addEventListener('pointerleave', () => { hover = false; update(); });
    viewport.addEventListener('focusin', () => { focus = true; update(); });
    viewport.addEventListener('focusout', () => { focus = false; update(); });
    viewport.addEventListener('mousedown', event => { event.preventDefault(); });
    viewport.addEventListener('pointerdown', event => { if (event.pointerType === 'mouse') { dragging = true; update(); return; } dragging = true;start = {x: event.clientX, y: event.clientY};update(); });
    window.addEventListener('pointerup', event => {
        if (!dragging) return;
        if (event.pointerType === 'mouse') { dragging = false; hover = viewport.matches(':hover'); start = null; update(); return; }
        dragging = false;focus = false;
        if (start && Math.hypot(event.clientX - start.x, event.clientY - start.y) < 8) manual = !manual;
        else manual = true;
        start = null;update();
    });
    window.addEventListener('pointercancel', event => { if (event.pointerType === 'mouse') { dragging = false; hover = false; start = null; update(); return; } if (dragging) manual = true;dragging = false;start = null;update(); });
    window.addEventListener('blur', () => { dragging = false; start = null; hover = false; update(); });
    viewport.addEventListener('keydown', event => { if (event.code === 'Space') { event.preventDefault();manual = !manual;focus = false;update(); } });
    document.addEventListener('visibilitychange', update);
    reduced.addEventListener('change', build);
    new ResizeObserver(build).observe(viewport);
    new IntersectionObserver(entries => { visible = entries[0].isIntersecting;update(); }).observe(root);
    document.fonts?.ready.then(build);
    build();
})();
