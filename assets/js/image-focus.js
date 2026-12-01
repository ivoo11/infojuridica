(() => {
    const panel = document.querySelector('[data-image-focus]');
    if (!panel) return;
    const form = panel.closest('form');
    const file = form.elements.image;
    const x = form.elements.focus_x, y = form.elements.focus_y;
    const stage = panel.querySelector('[data-focus-stage]');
    const images = [...panel.querySelectorAll('[data-focus-image]')];
    let objectURL = null, drag = null;
    function render() { images.forEach(img => img.style.objectPosition = `${x.value}% ${y.value}%`); }
    function change() { render(); x.dispatchEvent(new Event('input', {bubbles: true})); }
    function source(url) { panel.hidden = !url; images.forEach(img => { if (url) img.src = url; else img.removeAttribute('src'); }); render(); }
    source(panel.dataset.source);
    file.addEventListener('change', () => {
        if (objectURL) URL.revokeObjectURL(objectURL);
        objectURL = file.files[0] ? URL.createObjectURL(file.files[0]) : null;
        if (objectURL) { x.value = 50; y.value = 50; }
        source(objectURL || panel.dataset.source); change();
    });
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    panel.querySelector('[data-focus-reset]').addEventListener('click', () => { x.value = 50; y.value = 50; change(); });
    stage.addEventListener('pointerdown', event => {
        if (event.button !== 0 || !images[0].naturalWidth) return;
        const rect = stage.getBoundingClientRect(), img = images[0];
        const scale = Math.max(rect.width / img.naturalWidth, rect.height / img.naturalHeight);
        drag = {id: event.pointerId, left: event.clientX, top: event.clientY, x: +x.value, y: +y.value,
            overflowX: img.naturalWidth * scale - rect.width, overflowY: img.naturalHeight * scale - rect.height};
        stage.setPointerCapture(event.pointerId);
    });
    stage.addEventListener('pointermove', event => {
        if (!drag || drag.id !== event.pointerId) return;
        const clamp = n => Math.max(0, Math.min(100, Math.round(n)));
        if (drag.overflowX > 1) x.value = clamp(drag.x - (event.clientX - drag.left) / drag.overflowX * 100);
        if (drag.overflowY > 1) y.value = clamp(drag.y - (event.clientY - drag.top) / drag.overflowY * 100);
        change();
    });
    ['pointerup','pointercancel','lostpointercapture'].forEach(type => stage.addEventListener(type, () => { drag = null; }));
})();
