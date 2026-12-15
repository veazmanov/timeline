// The live preview beside an entry's form: the card Present will show, redrawn as you type, using the same
// cards as Present (cards.js). It reads the form's own fields; nothing is saved until you press Save.
(() => {
  const box = document.querySelector('[data-preview]');
  if (!box) return;
  const form = box.closest('.with-preview').querySelector('form.stack');
  const P = JSON.parse(document.getElementById('preview-data').textContent); // { type, name, born, stays }
  const { esc, rich } = window.Cards;
  const $f = name => form.elements.namedItem(name);
  const val = name => { const el = $f(name); return el && 'value' in el ? String(el.value || '').trim() : ''; };
  const optText = sel => (sel?.selectedOptions?.[0]?.textContent || '').split(' — ')[0].trim();
  // A list with "＋ New …": the typed name for a new one, else the chosen one's name.
  const pick = (idName, newName) => { const sel = $f(idName); if (!sel || !sel.value) return ''; return sel.value === 'new' ? val(newName) : optText(sel); };
  const date = (p = '', circa = false) => window.Cards.dateLabel(+val(p + 'year') || 0, +val(p + 'month') || 0, +val(p + 'day') || 0, circa);
  const ticked = name => !!form.querySelector(`input[type=checkbox][name="${name}"]`)?.checked;
  const circa = () => ticked('circa');

  // Where he was living in a year: the last stay that had started by then.
  const hisPlace = y => (P.stays.filter(s => s.y0 <= y && y <= s.y1).pop() || {}).place || '';
  const ageText = (y0, y1) => P.born == null || !y0 ? '' : ` · age ${y0 - P.born}${y1 && y1 !== y0 ? '–' + (y1 - P.born) : ''}`;

  const cite = (work, page) => !work || /^— /.test(work) ? '' : page?.trim() ? `${work}, ${page.trim()}` : work;
  // Pictures: those already saved , then the links typed below, each with its part.
  function pictures() {
    const saved = [...form.querySelectorAll('.photo')].map(ph => ({
      url: ph.querySelector('img')?.getAttribute('src'), caption: ph.querySelector('input[name^="captions["]')?.value || '',
      titlePage: !!ph.querySelector('input[name="title_page"]')?.checked, part: ph.querySelector('select[name^="image_parts["]')?.value || '',
      source: cite(optText(ph.querySelector('select[name^="image_sources["]')) , ph.querySelector('input[name^="image_locators["]')?.value) }));
    const newPart = val('image_links_part');
    const newSource = cite(val('image_links_source') === 'new' ? val('image_links_source_short') : optText($f('image_links_source')), val('image_links_locator'));
    const typed = val('image_links').split('\n').map(l => l.trim()).filter(l => /^https?:\/\//i.test(l)).map(l => {
      const [url, ...cap] = l.split(/\s+/); return { url, caption: cap.join(' '), part: newPart, source: newSource };
    });
    return [...saved, ...typed].sort((a, b) => b.titlePage - a.titlePage); // a title page comes first
  }
  // Parts (a book's contents, a place's things): as typed, in order, keyed like the form ("id:5", "new:…").
  const parts = () => [...form.querySelectorAll('[data-parts] .part')]
    .map(p => ({ id: p.querySelector('[data-part-key]').value, heading: p.querySelector('[data-part-heading]').value.trim(),
      locator: p.querySelector('input[name$="[locator]"]')?.value.trim() || '', caption: p.querySelector('input[name$="[caption]"]')?.value.trim() || '' }))
    .filter(p => p.heading);
  const forParts = list => list.map(x => ({ ...x, part: x.part || null }));
  const source = () => {
    const s = val('source_id') === 'new' ? val('source_short') : optText($f('source_id'));
    return s && val('source_locator') ? `${s}, ${val('source_locator')}` : s;
  };
  const note = text => `<p class="pv-hint">${text}</p>`;

  let bookPage = 0; // the page of the book on show in the preview
  function render() {
    let plates;
    const y = +val('year') || +val('start_year') || 0;
    let html = '';
    if (P.type === 'letters') {
      const l = { direction: val('direction') || 'sent', correspondent: pick('person_id', 'correspondent'), place: pick('correspondent_place_id', 'correspondent_place'),
        sentFrom: pick('sent_from_id', 'sent_from'), when: date('', circa()), caption: val('caption'), body: val('body'), bodyTranslation: val('body_translation'), images: pictures() };
      html = `<article class="sheet">${window.Cards.letter(l, { name: P.name, hisPlace: hisPlace(y) })}</article>`
        + (!form.querySelector('input[type=checkbox][name="present"]')?.checked ? note('Not ticked “in the presentation”: Present will skip it.') : '');
    } else if (P.type === 'documents') {
      const s = source();
      const when = date('', circa()) || 'Undated';
      html = `<article class="document-sheet">${window.Cards.documentCard({ when, title: val('title') || 'Document', recipient: val('recipient'), body: val('body'), caption: val('caption'), reference: cite(s, val('source_locator')), images: pictures() })}</article>`;
    } else if (P.type === 'quotes') {
      const s = source();
      html = `<article class="lit">${window.Cards.lit({ when: date(), text: val('text'), source_short: s })}</article>`;
    } else if (P.type === 'events') {
      const kind = val('kind');
      html = `<div class="${kind === 'wedding' ? 'invite' : 'ov-panel t-events'}">${window.Cards.event({ kind, elsewhere: ticked('elsewhere'), name1: val('name_1'), name2: val('name_2'), place: val('place'), when: date('', circa()), title: val('title'), caption: val('caption'), images: pictures() }, ageText(y))}</div>`;
    } else if (P.type === 'publications') {
      const ps = parts(), imgs = pictures();
      bookPage = Math.min(bookPage, ps.length);
      const xs = [...form.querySelectorAll('.extract-list:not(.part-list) .extract')].map(x => ({
        text: x.querySelector('textarea[name$="[text]"]')?.value.trim() || '', translation: x.querySelector('textarea[name$="[translation]"]')?.value.trim() || '',
        locator: x.querySelector('input[name$="[locator]"]')?.value.trim() || '', part: x.querySelector('select[name$="[part]"]')?.value || null })).filter(x => x.text);
      const e = { title: val('short_title') || val('title'), full: val('title'), translated: val('title_translated'), when: date(), caption: val('caption'), parts: ps, extracts: forParts(xs) };
      const part = ps[bookPage - 1];
      plates = imgs.filter(im => part ? im.part === part.id : !im.part);
      if (!plates.length) plates = imgs.filter(im => im.titlePage).slice(0, 1);
      html = `<article class="book${plates.length ? '' : ' single'}">
        ${plates.length ? '<section class="bk-page bk-left"></section>' : ''}
        <section class="bk-page bk-right">${bookPage ? window.Cards.bookPart(e, bookPage) : window.Cards.bookFront(e, { name: P.name, place: hisPlace(y) })}</section></article>`
        + (ps.length ? note('Click a heading (or Contents) to turn the page, as in Present.') : '');
    } else if (P.type === 'locations') {
      const place = pick('place_id', 'place'), away = ticked('elsewhere'); // the same date twice reads as one
      const imgs = pictures(), ps = parts();
      const card = (title, caption, list) => (list.length || title) ? `<figure class="place-pics${title ? ' thing' : ''}">${title ? `<div class="pp-title">${rich(title)}</div>` : ''}${caption ? `<div class="pp-cap">${rich(caption)}</div>` : ''}
        ${list.length ? `<img class="main" src="${esc(list[0].url)}" alt=""><figcaption>${rich(list[0].caption || '')}${window.Cards.credit(list[0])}</figcaption>` : ''}${list.length > 1 ? `<div class="pp-thumbs">${list.map(im => `<span class="pp-thumb"><img src="${esc(im.url)}" alt=""></span>`).join('')}</div>` : ''}</figure>` : '';
      const own = imgs.filter(im => !im.part);
      html = `<div class="map-corner pv-corner"><div class="caption">${window.Cards.placeCaption(place, '', val('caption'), '', away)}</div>${card('', '', own)}</div>`
        + ps.map((p, i) => `<p class="pv-step">→ ${i + 1}</p><div class="map-corner pv-corner">${card(p.heading, p.caption, imgs.filter(im => im.part === p.id))}</div>`).join('');
    }
    box.querySelector('.pv-stage').innerHTML = html;
    if (plates) window.Cards.bookPictures(box.querySelector('.book'), plates, i => window.Lightbox?.open(plates, i));
    box.querySelectorAll('.bk-right button[data-page]').forEach(b => b.onclick = () => { bookPage = +b.dataset.page; render(); });
  }
  let t;
  const later = () => { clearTimeout(t); t = setTimeout(render, 120); };
  form.addEventListener('input', later);
  form.addEventListener('change', later);
  form.addEventListener('click', e => { if (e.target.closest('[data-move], [data-add]')) setTimeout(render, 30); });
  render();
})();
