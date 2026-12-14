// Any picture full screen: click an image with data-zoom (its siblings in the same [data-gallery] become
// the gallery), or call Lightbox.open([{url, caption, source}], i). ← → move, Esc or a click on the background closes.
// Present opens it with { step }: then ← → (and a clicker) go to step(±1), so the presentation moves on through
// the pictures and past the last one, and { onClose } hears when it's closed.
(() => {
  let items = [], i = 0, box = null, opts = {};
  const rich = s => esc(s).replace(/\*([^\s*](?:[^*]*[^\s*])?)\*/g, '<em>$1</em>');
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');

  function build() {
    box = document.createElement('div');
    box.className = 'lb'; box.hidden = true;
    box.setAttribute('role', 'dialog'); box.setAttribute('aria-label', 'Picture');
    box.innerHTML = `<button class="lb-close" aria-label="Close">×</button>
      <button class="lb-prev" aria-label="Previous picture">‹</button>
      <figure><img alt=""><figcaption></figcaption></figure>
      <button class="lb-next" aria-label="Next picture">›</button>`;
    document.body.appendChild(box);
    box.querySelector('.lb-close').onclick = close;
    box.querySelector('.lb-prev').onclick = () => opts.step ? opts.step(-1) : show(i - 1);
    box.querySelector('.lb-next').onclick = () => opts.step ? opts.step(1) : show(i + 1);
    box.addEventListener('click', e => { if (e.target === box || e.target.tagName === 'FIGURE') close(); });
  }
  function show(j) {
    i = (j + items.length) % items.length;
    const it = items[i];
    box.querySelector('img').src = it.url;
    box.querySelector('img').alt = it.caption || '';
    box.querySelector('figcaption').innerHTML = rich(it.caption || '') + (it.source ? ` <cite class="lb-src">${rich(it.source)}</cite>` : '')
      + (items.length > 1 ? ` <span>${i + 1} / ${items.length}</span>` : '');
    box.querySelectorAll('.lb-prev, .lb-next').forEach(b => (b.hidden = items.length < 2 && !opts.step));
  }
  function open(list, start = 0, options = {}) {
    if (!list.length) return;
    if (!box) build();
    items = list; opts = options; box.hidden = false; show(start);
  }
  function close() { if (box && !box.hidden) { box.hidden = true; opts.onClose?.(); opts = {}; } }

  // Keys go to the picture first (capture), so ← → don't also step the timeline underneath.
  window.addEventListener('keydown', e => {
    if (!box || box.hidden) return;
    const k = { ArrowRight: 1, PageDown: 1, ' ': 1, ArrowLeft: -1, PageUp: -1 }[e.key];
    if (k && opts.step) opts.step(k);
    else if (k) show(i + k);
    else if (e.key === 'Escape') close();
    else return;
    e.preventDefault(); e.stopImmediatePropagation();
  }, true);

  document.addEventListener('click', e => {
    const img = e.target.closest('img[data-zoom]'); if (!img) return;
    e.preventDefault();
    const group = img.closest('[data-gallery]');
    const imgs = group ? [...group.querySelectorAll('img[data-zoom]')] : [img];
    open(imgs.map(x => ({ url: x.currentSrc || x.src, caption: x.dataset.caption || x.alt })), imgs.indexOf(img));
  });

  window.Lightbox = { open, close, show: j => box && !box.hidden && show(j), get isOpen() { return !!box && !box.hidden; } };
})();
