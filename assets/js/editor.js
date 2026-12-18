(() => {
  const input = document.getElementById('articleBody');
  const preview = document.getElementById('bodyPreviewContent');
  if (!input || !preview) return;
  const form = input.closest('form');
  const cancel = document.getElementById('cancelChanges');
  const snapshot = () => JSON.stringify(Array.from(new FormData(form), ([key, value]) =>
    [key, value instanceof File ? (value.name ? [value.name, value.size, value.lastModified] : '') : value]
  ));
  const type = form.querySelector('[name="type"]');
  const imageFields = document.getElementById('publicationImage');
  const opinionHelp = document.getElementById('opinionImageHelp');
  function updatePublicationType() {
    const opinion = type?.value === 'opinion';
    const interview = type?.value === 'interview';
    const debateHelp = document.getElementById('debateCategoryHelp');
    if (debateHelp) debateHelp.hidden = type?.value !== 'debate';
    const personLabel = document.getElementById('publicationPersonLabel');
    if (personLabel) personLabel.textContent = interview ? 'Persona entrevistada' : 'Autor';
    const defaultPerson = form.querySelector('[name="author_id"] option[value=""]');
    if (defaultPerson) defaultPerson.textContent = interview ? 'Seleccioná al entrevistado' : 'Redacción INFO JURÍDICA';
    const interviewHelp = document.getElementById('interviewHelp');
    if (interviewHelp) interviewHelp.hidden = !interview;
    const questionButton = form.querySelector('[data-format="question"]');
    if (questionButton) questionButton.hidden = !interview;
    render();
    if (imageFields) {
      imageFields.hidden = opinion;
      imageFields.querySelectorAll('input').forEach(field => { field.disabled = opinion; });
    }
    if (opinionHelp) opinionHelp.hidden = !opinion;
  }
  type?.addEventListener('change', updatePublicationType);
  updatePublicationType();
  const initialValues = snapshot();
  cancel?.addEventListener('click', event => {
    if (snapshot() !== initialValues && !window.confirm('¿Descartar los cambios sin guardar? La versión guardada se conserva.')) {
      event.preventDefault();
    }
  });
  function validLink(value) {
    if (value.length > 2048 || /[\s<>"\x00-\x1f]/u.test(value)) return null;
    try { const url = new URL(value); return ['https:', 'http:'].includes(url.protocol) && !url.username && !url.password ? url.href.replace(/\(/g, '%28').replace(/\)/g, '%29') : null; } catch (e) { return null; }
  }
  function inlineNodes(element, text, depth = 0) {
    if (depth > 8) { element.append(document.createTextNode(text)); return; }
    const pattern = /\[[^\]\r\n]+\]\(https?:\/\/[^\s<>()]+\)|\*\*[^\r\n*]+\*\*/giu;
    let cursor = 0;
    for (const match of text.matchAll(pattern)) {
      element.append(document.createTextNode(text.slice(cursor, match.index)));
      const token = match[0];
      if (token.startsWith('**')) { const strong = document.createElement('strong'); inlineNodes(strong, token.slice(2, -2), depth + 1); element.append(strong); }
      else {
        const link = token.match(/^\[([^\]\r\n]+)\]\((https?:\/\/[^\s<>()]+)\)$/iu);
        const href = link && validLink(link[2]);
        if (href) { const anchor = document.createElement('a'); anchor.href = href; anchor.target = '_blank'; anchor.rel = 'noopener noreferrer'; inlineNodes(anchor, link[1], depth + 1); element.append(anchor); }
        else element.append(document.createTextNode(token));
      }
      cursor = match.index + token.length;
    }
    element.append(document.createTextNode(text.slice(cursor)));
  }
  const linkPanel = document.getElementById('linkEditor');
  const linkText = document.getElementById('linkText');
  const linkUrl = document.getElementById('linkUrl');
  const linkError = document.getElementById('linkError');
  const removeLink = document.getElementById('removeLink');
  let linkRange = [0, 0];
  function closeLink() {
    linkPanel.hidden = true; linkText.disabled = true; linkUrl.disabled = true; linkError.hidden = true; input.focus();
  }
  function openLink() {
    if (!linkPanel) return;
    let start = input.selectionStart, end = input.selectionEnd;
    for (const match of input.value.matchAll(/\[([^\]\r\n]+)\]\((https?:\/\/[^\s<>()]+)\)/giu)) {
      if (start >= match.index && end <= match.index + match[0].length) { start = match.index; end = start + match[0].length; break; }
    }
    linkRange = [start, end];
    const selection = input.value.slice(start, end);
    const existing = selection.match(/^\[([^\]\r\n]+)\]\((https?:\/\/[^\s<>()]+)\)$/iu);
    linkText.value = existing ? existing[1] : selection.trim(); linkUrl.value = existing ? existing[2] : '';
    removeLink.hidden = !existing; linkError.hidden = true; linkPanel.hidden = false; linkText.disabled = false; linkUrl.disabled = false;
    (linkText.value ? linkUrl : linkText).focus();
  }
  function applyLink() {
    const text = linkText.value.trim(), href = validLink(linkUrl.value.trim());
    if (!text || /[\[\]\r\n]/.test(text) || !href) { linkError.textContent = 'Escribí un texto sin saltos de línea y una dirección válida que comience con https:// o http://.'; linkError.hidden = false; return; }
    input.setRangeText(`[${text}](${href})`, ...linkRange, 'select');
    input.dispatchEvent(new Event('input', { bubbles: true })); document.getElementById('bodyPreview').open = true; closeLink();
  }
  document.querySelector('[data-inline="link"]')?.addEventListener('click', openLink);
  document.getElementById('applyLink')?.addEventListener('click', applyLink);
  document.getElementById('cancelLink')?.addEventListener('click', closeLink);
  removeLink?.addEventListener('click', () => { input.setRangeText(linkText.value, ...linkRange, 'select'); input.dispatchEvent(new Event('input', { bubbles: true })); closeLink(); });
  linkPanel?.addEventListener('keydown', event => { if (event.key === 'Escape') { event.preventDefault(); closeLink(); } else if (event.key === 'Enter') { event.preventDefault(); applyLink(); } });
  input.addEventListener('keydown', event => { if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); openLink(); } });
  function boldSelection() {
    let start = input.selectionStart, end = input.selectionEnd;
    let selected = input.value.slice(start, end);
    if (!selected.trim() || /[\r\n]/.test(selected)) {
      window.alert('Seleccioná una palabra o frase dentro de un párrafo para aplicar negrita.');
      input.focus();
      return;
    }
    let replacement;
    if (selected.startsWith('**') && selected.endsWith('**') && selected.length > 4) {
      replacement = selected.slice(2, -2);
    } else if (input.value.slice(start - 2, start) === '**' && input.value.slice(end, end + 2) === '**') {
      start -= 2; end += 2; replacement = selected;
    } else {
      const leading = selected.match(/^\s*/)[0].length;
      const trailing = selected.match(/\s*$/)[0].length;
      start += leading; end -= trailing;
      selected = input.value.slice(start, end);
      replacement = '**' + selected + '**';
    }
    input.setRangeText(replacement, start, end, 'select');
    input.dispatchEvent(new Event('input', { bubbles: true }));
    document.getElementById('bodyPreview').open = true;
    input.focus();
  }
  document.querySelector('[data-inline="bold"]')?.addEventListener('click', boldSelection);
  input.addEventListener('keydown', event => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'b') {
      event.preventDefault(); boldSelection();
    }
  });
  function render() {
    preview.replaceChildren();
    input.value.trim().split(/\r?\n\s*\r?\n/).filter(Boolean).forEach(block => {
      const photoMark = type?.value === 'interview' && block.trim().match(/^\[\[fotos:([1-9][0-9]{0,5})\]\]$/);
      if(photoMark){const holder=document.createElement('div');holder.className='interview-body-photo-preview';holder.textContent='Bloque de fotos '+photoMark[1];preview.append(holder);input.dispatchEvent(new CustomEvent('ij:photo-preview',{detail:{key:Number(photoMark[1]),holder}}));return;}
      const quote = block.startsWith('> '), heading = block.startsWith('## '), question = type?.value === 'interview' && block.startsWith('? ');
      const element = document.createElement(quote ? 'blockquote' : heading || question ? 'h2' : 'p');
      if (question) element.className = 'interview-question';
      inlineNodes(element, question ? block.slice(2) : quote ? block.replace(/^> ?/gm, '') : heading ? block.slice(3) : block);
      preview.append(element);
    });
  }
  document.querySelectorAll('[data-format]').forEach(button => button.addEventListener('click', () => {
    const value = input.value;
    let start = input.selectionStart, end = input.selectionEnd;
    const boundary = value.lastIndexOf('\n\n', Math.max(0, start - 1));
    start = boundary < 0 ? 0 : boundary + 2;
    const next = value.indexOf('\n\n', end);
    end = next < 0 ? value.length : next;
    let block = value.slice(start, end).replace(/^(?:> ?|## |\? )/gm, '');
    if (!block.trim()) block = button.dataset.format === 'quote' ? 'Escribí la cita aquí' : 'Escribí el texto aquí';
    if (button.dataset.format === 'quote') block = block.split('\n\n').map(part => '> ' + part).join('\n\n');
    if (button.dataset.format === 'heading') block = '## ' + block;
    if (button.dataset.format === 'question') block = block.split(/\n\s*\n/).map(part => '? ' + part).join('\n\n');
    input.setRangeText(block, start, end, 'select');
    input.dispatchEvent(new Event('input', { bubbles: true }));
    document.getElementById('bodyPreview').open = true;
    input.focus();
  }));
  function clipboardBody(clipboard) {
    const plain = clipboard.getData('text/plain').replace(/\r\n?/g, '\n');
    const html = clipboard.getData('text/html');
    if (html) {
      // Parse only in a detached document; pasted markup never enters the editor.
      const document = new DOMParser().parseFromString(html, 'text/html');
      const blocks = new Set(['P', 'DIV', 'SECTION', 'ARTICLE', 'LI', 'UL', 'OL', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BLOCKQUOTE', 'TR']);
      const ignored = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEMPLATE', 'HEAD']);
      function read(node) {
        if (node.nodeType === Node.TEXT_NODE) return node.textContent.replace(/\s+/g, ' ');
        if (node.nodeType !== Node.ELEMENT_NODE || ignored.has(node.tagName)) return '';
        if (node.tagName === 'BR') return '\n';
        let text = Array.from(node.childNodes, read).join('');
        if (node.tagName === 'A') { const href = validLink(node.getAttribute('href') || ''); if (href && text.trim() && !/[\[\]\r\n]/.test(text)) text = `[${text.trim()}](${href})`; }
        if (['STRONG', 'B'].includes(node.tagName) && text.trim() && !/[\r\n]/.test(text)) text = '**' + text + '**';
        if (blocks.has(node.tagName)) text = '\n\n' + text.trim() + '\n\n';
        return text;
      }
      const text = read(document.body).replace(/[^\S\n]*\n[^\S\n]*/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
      if (text) return text;
    }
    // Plain-text sources often separate paragraphs with just one newline.
    // Keep existing blank lines instead of doubling them again.
    return plain.replace(/\n(?:[^\S\n]*\n)*/g, '\n\n');
  }
  input.addEventListener('paste', event => {
    if (!event.clipboardData) return;
    const text = clipboardBody(event.clipboardData);
    if (!text) return;
    event.preventDefault();
    input.setRangeText(text, input.selectionStart, input.selectionEnd, 'end');
    input.dispatchEvent(new Event('input', { bubbles: true }));
  });
  input.addEventListener('input', render);
  render();
})();
