(() => {
  const cancel = document.getElementById('cancelPortadaChanges');
  const form = cancel?.closest('form');
  if (!form) return;
  const selects = [...form.querySelectorAll('select[name="lead"], select[name="side1"], select[name="side2"], select[name="side3"]')];
  const previous = new Map(selects.map(select => [select, select.value]));
  const status = document.createElement('p');
  status.className = 'help';
  status.setAttribute('role', 'status');
  status.hidden = true;
  form.querySelector('.toolbar')?.before(status);
  selects.forEach(select => select.addEventListener('change', () => {
    const oldValue = previous.get(select);
    const other = select.value && selects.find(item => item !== select && item.value === select.value);
    status.hidden = true;
    if (other) {
      // Keep the displaced selection even if it is a reserved, currently hidden publication.
      if (oldValue && ![...other.options].some(option => option.value === oldValue)) {
        const option = [...select.options].find(option => option.value === oldValue);
        if (option) other.add(option.cloneNode(true));
      }
      other.value = oldValue;
      const label = item => item.closest('fieldset').querySelector('legend').textContent.trim();
      status.textContent = `Intercambiamos ${label(select)} y ${label(other)}. Guardá la portada para aplicar el cambio.`;
      status.hidden = false;
      other.dispatchEvent(new Event('input', { bubbles: true }));
    }
    selects.forEach(item => previous.set(item, item.value));
  }));
  const snapshot = () => JSON.stringify(Array.from(new FormData(form).entries()));
  const initial = snapshot();
  cancel.addEventListener('click', event => {
    if (snapshot() !== initial && !window.confirm('¿Descartar los cambios sin guardar? La portada guardada se conserva.')) event.preventDefault();
  });
})();
