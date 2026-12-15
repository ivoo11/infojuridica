(() => {
  const root = document.getElementById('interviewPhotosEditor');
  const body = document.getElementById('articleBody');
  if (!root || !body) return;
  const form = body.closest('form'), type = form.elements.namedItem('type');
  const metadata = form.elements.namedItem('interview_blocks');
  const uploadCount = form.elements.namedItem('interview_upload_count');
  const container = root.querySelector('[data-photo-blocks]');
  const saved = new Map(JSON.parse(document.getElementById('interviewSavedPhotos').textContent).map(b => [b.key, b]));
  const cards = new Map(), previews = new Map();
  let blocks = [], lastJSON = '', nextKey = 1;
  const clamp = n => Math.max(0,Math.min(100,Math.round(Number(n))));
  const point = (b,i) => b.focus[i] ||= {x:50,y:50};
  const position = (b,i) => `${point(b,i).x}% ${point(b,i).y}%`;
  const node = (tag, text, className) => { const el = document.createElement(tag); if (text) el.textContent = text; if (className) el.className = className; return el; };
  const activeUploads = () => [...root.querySelectorAll('input[type=file]')].filter(el => !el.disabled).reduce((sum, el) => sum + el.files.length, 0);
  function sync() {
    metadata.value = JSON.stringify(blocks);
    lastJSON = metadata.value;
    uploadCount.value = String(activeUploads());
    root.querySelectorAll('[data-add-photo]').forEach(button => { button.disabled = blocks.length >= 12; });
  }
  function source(key, index) { return previews.get(`${key}:${index}`) || saved.get(key)?.images[index]?.src || ''; }
  function status() {
    for (const b of blocks) {
      const card = cards.get(b.key); if (!card) continue;
      const count = body.value.split(`[[fotos:${b.key}]]`).length - 1;
      card.querySelector('.photo-block-status').textContent = b.deleted ? 'Se eliminará al guardar. Sus fotos todavía se conservan.' : count ? `Insertado en el cuerpo${count > 1 ? ` (${count} veces)` : ''}.` : 'Este bloque no está insertado en el cuerpo. Sus fotos se conservan.';
    }
  }
  function changed() { sync(); status(); body.dispatchEvent(new Event('input', { bubbles: true })); }
  function preview(key, holder) {
    const b = blocks.find(b => b.key === key && !b.deleted); holder.replaceChildren();
    if (!b) { holder.append(node('p', `El bloque de fotos ${key} no está disponible. Revisá su marca.`, 'photo-preview-missing')); return; }
    const figure = node('figure', '', `interview-photos interview-photos-${b.layout}`), grid = node('div', '', 'interview-photo-grid');
    const count = b.layout === 'mosaic' ? 5 : b.layout === 'duo' ? 2 : 1;
    for (let i = 0; i < count; i++) {
      const cell = node('div', '', 'interview-photo-cell'), src = source(key, i);
      if (src) { const img = node('img'); img.src = src; img.alt = b.alts[i] || 'Fotografía de la entrevista'; img.style.objectPosition=position(b,i); cell.append(img); }
      else cell.append(node('p', `Foto ${i + 1} pendiente de carga`, 'photo-preview-missing'));
      grid.append(cell);
    }
    figure.append(grid);
    const caption = [b.caption, b.credit].filter(Boolean).join(' · ');
    if (caption) figure.append(node('figcaption', caption));
    holder.append(figure);
  }
  body.addEventListener('ij:photo-preview', event => preview(event.detail.key, event.detail.holder));
  function insert(b) {
    const mark = `[[fotos:${b.key}]]`;
    let position = body.selectionEnd;
    if (position > 0 && !body.value.slice(0, position).endsWith('\n\n')) {
      const next = body.value.indexOf('\n\n', position); position = next < 0 ? body.value.length : next;
    }
    const before = body.value.slice(0, position).trimEnd(), after = body.value.slice(position).trimStart();
    body.value = `${before ? before + '\n\n' : ''}${mark}\n\n${after}`;
    body.focus(); const cursor = (before ? before.length + 2 : 0) + mark.length + 2;
    body.setSelectionRange(cursor, cursor); changed(); document.getElementById('bodyPreview').open = true;
  }
  function button(text, callback) { const el = node('button', text); el.type = 'button'; el.addEventListener('click', callback); return el; }
  function createCard(b) {
    const card = node('details', '', 'interview-photo-block'); card.dataset.photoKey = b.key; card.open = !saved.has(b.key);
    const summary = node('summary', `Bloque ${b.key} · ${b.layout === 'mosaic' ? 'Mosaico de 5 fotos' : b.layout === 'duo' ? 'Mosaico de 2 fotos' : 'Foto única'}`);
    const state = node('p', '', 'photo-block-status'), content = node('div');
    card.append(summary, state, content);
    const count = b.layout === 'mosaic' ? 5 : b.layout === 'duo' ? 2 : 1;
    const slots = node('div', '', `gallery-upload-grid${count === 1 ? ' is-single' : ''}`);
    for (let i = 0; i < count; i++) {
      const slot = node('div'), label = node('label', `${count === 1 ? 'Imagen' : b.layout === 'duo' ? `Foto ${i + 1}` : i === 0 ? 'Foto grande' : `Foto pequeña ${i}`} · ${saved.has(b.key) ? 'Reemplazar (opcional)' : 'Subir'}`);
      const img = node('img', '', 'gallery-thumb'); img.alt = `Vista previa de la foto ${i + 1}`;
      const stage=node('div','','gallery-focus-stage');stage.dataset.focusSlot=String(i);stage.style.aspectRatio=b.layout==='single'?'16/9':b.layout==='duo'?'1':'1.1';stage.tabIndex=0;stage.setAttribute('role','group');stage.setAttribute('aria-label',`Encuadre de la foto ${i+1}. Arrastrá o usá las flechas del teclado.`);img.draggable=false;stage.append(img);
      const src = source(b.key, i); if (src) img.src = src; else stage.hidden = true;
      img.style.objectPosition=position(b,i);
      let drag=null;
      function focusChanged(){img.style.objectPosition=position(b,i);changed();}
      stage.addEventListener('pointerdown',event=>{if(event.button!==0||!img.naturalWidth)return;const rect=stage.getBoundingClientRect(),scale=Math.max(rect.width/img.naturalWidth,rect.height/img.naturalHeight);drag={id:event.pointerId,left:event.clientX,top:event.clientY,x:point(b,i).x,y:point(b,i).y,overflowX:img.naturalWidth*scale-rect.width,overflowY:img.naturalHeight*scale-rect.height};stage.setPointerCapture(event.pointerId);});
      stage.addEventListener('pointermove',event=>{if(!drag||drag.id!==event.pointerId)return;if(drag.overflowX>1)point(b,i).x=clamp(drag.x-(event.clientX-drag.left)/drag.overflowX*100);if(drag.overflowY>1)point(b,i).y=clamp(drag.y-(event.clientY-drag.top)/drag.overflowY*100);focusChanged();});
      ['pointerup','pointercancel','lostpointercapture'].forEach(name=>stage.addEventListener(name,()=>{drag=null;}));
      stage.addEventListener('keydown',event=>{const moves={ArrowLeft:['x',5],ArrowRight:['x',-5],ArrowUp:['y',5],ArrowDown:['y',-5]};if(event.key==='Home'){event.preventDefault();b.focus[i]={x:50,y:50};focusChanged();}else if(moves[event.key]){event.preventDefault();const[axis,delta]=moves[event.key];point(b,i)[axis]=clamp(point(b,i)[axis]+delta);focusChanged();}});
      const hint=node('p','Arrastrá la foto para elegir el encuadre. Se guarda con la publicación.','help');
      const center=button('Centrar foto',()=>{b.focus[i]={x:50,y:50};focusChanged();});
      const file = node('input'); file.type = 'file'; file.name = `interview_photo_${b.key}_${i}`; file.accept = 'image/jpeg,image/png,image/webp';
      file.addEventListener('change', () => {
        const key = `${b.key}:${i}`, previous = previews.get(key); if (previous) URL.revokeObjectURL(previous);
        if (file.files[0]) {previews.set(key, URL.createObjectURL(file.files[0]));b.focus[i]={x:50,y:50};} else {previews.delete(key);const old=saved.get(b.key)?.images[i];b.focus[i]={x:old?.focus_x ?? 50,y:old?.focus_y ?? 50};}
        const src = source(b.key, i); stage.hidden = !src; img.style.objectPosition=position(b,i); if (src) img.src = src; else img.removeAttribute('src'); changed();
      });
      label.append(file); slot.append(stage,hint,center,label);
      const altLabel = node('label', 'Descripción de la foto (opcional)'), alt = node('input'); alt.type = 'text'; alt.maxLength = 240; alt.value = b.alts[i] || '';
      alt.addEventListener('input', () => { b.alts[i] = alt.value; changed(); }); altLabel.append(alt); slot.append(altLabel); slots.append(slot);
    }
    content.append(slots);
    const fields = node('div', '', 'gallery-meta');
    for (const [key, title, max] of [['caption', 'Epígrafe del bloque (opcional)', 500], ['credit', 'Crédito (opcional)', 240]]) {
      const label = node('label', title), input = node('input'); input.type = 'text'; input.maxLength = max; input.value = b[key];
      input.addEventListener('input', () => { b[key] = input.value; changed(); }); label.append(input); fields.append(label);
    }
    content.append(fields);
    const actions = node('div', '', 'editor-tools');
    actions.append(button('Insertar aquí', () => insert(b)), button('Eliminar bloque y sus fotos', () => {
      if (!confirm(`¿Eliminar el bloque ${b.key} y sus fotos al guardar? También se quitará su marca del cuerpo. Quitar solo la marca permite conservar las fotos.`)) return;
      b.deleted = true;
      body.value = body.value.replace(new RegExp(`\\[\\[fotos:${b.key}\\]\\]`, 'g'), '');
      deletedState(); changed();
    })); content.append(actions);
    const restore = button('Conservar bloque', () => { b.deleted = false; deletedState(); changed(); }); restore.hidden = !b.deleted; card.append(restore);
    function deletedState() {
      card.classList.toggle('is-deleted', !!b.deleted); content.hidden = !!b.deleted; restore.hidden = !b.deleted;
      content.querySelectorAll('input').forEach(input => { input.disabled = !!b.deleted || type.value !== 'interview'; });
    }
    deletedState(); cards.set(b.key, card); container.append(card);
  }
  function restoreMetadata() {
    if (metadata.value === lastJSON && cards.size) return;
    let data; try { data = JSON.parse(metadata.value); } catch { data = null; }
    if (!Array.isArray(data) || data.length > 12 || data.some(b => !b || !Number.isInteger(b.key) || b.key < 1 || b.key > 999999 || !['single', 'duo', 'mosaic'].includes(b.layout))) data = [...saved.values()].map(b => ({ key: b.key, layout: b.layout, caption: b.caption, credit: b.credit, alts: b.images.map(i => i.alt), focus:b.images.map(i=>({x:i.focus_x ?? 50,y:i.focus_y ?? 50})), deleted: false }));
    blocks = data.map(b => ({ key: b.key, layout: b.layout, caption: typeof b.caption === 'string' ? b.caption : '', credit: typeof b.credit === 'string' ? b.credit : '', alts: Array.isArray(b.alts) ? b.alts : [], focus:Array.from({length:b.layout==='mosaic'?5:b.layout==='duo'?2:1},(_,i)=>({x:clamp(b.focus?.[i]?.x ?? saved.get(b.key)?.images[i]?.focus_x ?? 50),y:clamp(b.focus?.[i]?.y ?? saved.get(b.key)?.images[i]?.focus_y ?? 50)})), deleted: !!b.deleted }));
    for (const url of previews.values()) URL.revokeObjectURL(url); previews.clear(); container.replaceChildren(); cards.clear();
    blocks.forEach(createCard); nextKey = Math.max(0, ...blocks.map(b => b.key)) + 1; sync(); status();
  }
  function updateType() {
    restoreMetadata(); root.hidden = type.value !== 'interview';
    for (const b of blocks) cards.get(b.key)?.querySelectorAll('input').forEach(input => { input.disabled = type.value !== 'interview' || b.deleted; });
    sync(); body.dispatchEvent(new Event('input', { bubbles: true }));
  }
  root.querySelectorAll('[data-add-photo]').forEach(el => el.addEventListener('click', () => {
    if (blocks.length >= 12 || nextKey > 999999) return;
    const b = { key: nextKey++, layout: el.dataset.addPhoto, caption: '', credit: '', alts: [], focus:[], deleted: false };
    blocks.push(b); createCard(b); changed(); cards.get(b.key).scrollIntoView({ block: 'nearest', behavior: 'auto' });
  }));
  body.addEventListener('input', status);
  type.addEventListener('change', updateType);
  form.addEventListener('submit', event => {
    sync(); if (type.value !== 'interview') return;
    const limit = Number(root.dataset.uploadLimit) || 20;
    const total = [...form.querySelectorAll('input[type=file]')].filter(el => !el.disabled).reduce((n, el) => n + el.files.length, 0);
    if (total > limit) { event.preventDefault(); event.stopImmediatePropagation(); alert(`Podés subir hasta ${limit} archivos por guardado. Guardá algunos bloques primero y luego agregá los demás.`); }
  }, true);
  updateType();
})();
