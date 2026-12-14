window.createOverlays = function ({ D, $, map, locate, reduce, age, EPS, editHref, inShow }) {
  const { esc, rich } = window.Cards;
  const letterLine = L.layerGroup().addTo(map); // a letter's way: from where it was written to where it went

  // ---------- what opens over the map: a book, a letter, secondary lit, or (below) a life event ----------
  function openOverlay(st, opts = {}) {
    letterLine.clearLayers(); $('overlay').classList.remove('with-way');
    $('tl').classList.toggle('reading-book', st.kind === 'publications');
    if (st.kind === 'publications') return openBook(st, opts.closed, opts.back);
    if (st.kind === 'letters') return openLetter(st);
    if (st.kind === 'quotes') return openLit(st);
    openEvent(st);
  }
  // A life event: a card with its age, caption and pictures.
  function openEvent(st) {
    const e = st.e, o = $('overlay'), imgs = e.images || [];
    o.innerHTML = `<div class="${e.kind === 'wedding' ? 'invite' : 'ov-panel t-events'}" role="dialog" aria-modal="false"><button class="ov-close" aria-label="Close">×</button>
      ${Cards.event(e, age(e.a, e.b - EPS))}
      ${D.editing && e.note ? `<p class="ov-note">${rich(e.note)}</p>` : ''}
      ${D.editing && e.reference ? `<p class="src">${rich(e.reference)}</p>` : ''}
      ${D.editing ? `<p class="ov-edit"><a href="${editHref('events', e.id)}">edit</a></p>` : ''}</div>`;
    o.querySelector('.ov-close').onclick = closeOverlay;
    // the big picture opens full screen, starting at whichever one is showing
    const main = o.querySelector('.ov-main img');
    if (main) main.onclick = () => window.Lightbox?.open(imgs, Math.max(0, imgs.findIndex(im => im.url === main.getAttribute('src'))));
    o.querySelectorAll('.ov-thumbs button').forEach(b => b.onclick = () => {
      const im = imgs[+b.dataset.i];
      o.querySelector('.ov-main img').src = im.url;
      o.querySelector('.ov-main figcaption').innerHTML = rich(im.caption || '') + Cards.credit(im);
      o.querySelectorAll('.ov-thumbs button').forEach(x => x.classList.toggle('on', x === b));
    });
    o.onclick = ev2 => { if (ev2.target === o) closeOverlay(); }; // a click on the darkened map closes it
    o.hidden = false;
  }
  // ---------- a letter: a folded sheet of paper ----------
  // Dateline as the writer would put it: where it was written and when. A sent letter was written where he was;
  // a received one where the correspondent was.
  function letterSheet(l, inBook) {
    // Laid out like a Penny Post letter: dateline on the right, "To NAME" centred, the text, the sender in brackets.
    const here = locate(l.a), hisPlace = here?.kind === 'at' ? here.s.place : here?.kind === 'travel' ? here.from.place : '';
    return `${Cards.letter(l, { name: D.name, hisPlace })}
      ${D.editing && l.summary ? `<p class="ov-note">${rich(l.summary)}</p>` : ''}
      ${l.reference ? `<p class="src">${rich(l.reference)}</p>` : ''}
      ${D.editing ? `<p class="ov-edit"><a href="${editHref('letters', l.id)}">edit${inBook ? ' letter' : ''}</a></p>` : ''}`;
  }
  // Pictures of a letter (the letter itself, an edition's page) open full screen.
  function wireThumbs(root, imgs) {
    root.querySelectorAll('.sh-thumbs button').forEach(b => b.onclick = () => window.Lightbox?.open(imgs, +b.dataset.i));
  }
  function openLetter(st) {
    const o = $('overlay');
    o.innerHTML = `<article class="sheet" role="dialog" aria-modal="false" aria-label="${esc(st.e.title)}"><button class="ov-close" aria-label="Close">×</button>${letterSheet(st.e)}</article>`;
    o.querySelector('.ov-close').onclick = closeOverlay;
    wireThumbs(o, st.e.images || []);
    o.onclick = ev2 => { if (ev2.target === o) closeOverlay(); };
    o.hidden = false;
    drawLetterWay(st.e);
  }
  // The letter's way on the map: a line from where it was written to where it went, the sheet moved to the right
  // so the map shows beside it. His end is the "sent from" place, else where he was living then.
  function drawLetterWay(l) {
    letterLine.clearLayers();
    const o = $('overlay'), wide = D.editing ? $('mapbox').clientWidth > 900 : matchMedia('(min-width: 901px)').matches;
    const here = locate(l.a), home = here?.kind === 'at' ? here.group[0] : here?.kind === 'travel' ? here.from : null;
    const his = l.sentLat != null && l.direction !== 'received' ? { lat: l.sentLat, lon: l.sentLon, name: l.sentFrom } : home && { lat: home.lat, lon: home.lon, name: home.place };
    const theirs = l.lat != null ? { lat: l.lat, lon: l.lon, name: l.place } : null;
    o.classList.toggle('with-way', !!(wide && his && theirs));
    if (!his || !theirs || (Math.abs(his.lat - theirs.lat) < 1e-4 && Math.abs(his.lon - theirs.lon) < 1e-4)) return;
    const [a, b] = l.direction === 'received' ? [theirs, his] : [his, theirs];
    // a gentle arc: a quadratic curve through a point lifted off the middle
    const mid = [(a.lat + b.lat) / 2 + (b.lon - a.lon) * 0.15, (a.lon + b.lon) / 2 - (b.lat - a.lat) * 0.15];
    const pts = Array.from({ length: 33 }, (_, i) => { const u = i / 32, v = 1 - u;
      return [v * v * a.lat + 2 * v * u * mid[0] + u * u * b.lat, v * v * a.lon + 2 * v * u * mid[1] + u * u * b.lon]; });
    L.polyline(pts, { className: 'letter-way', interactive: false }).addTo(letterLine);
    const end = (p, cls) => { // named, unless it's where he lives (the map names that already)
      const m = L.circleMarker([p.lat, p.lon], { radius: 5, className: 'letter-end ' + cls, interactive: false }).addTo(letterLine);
      if (p.name && !(home && p.name === home.place)) m.bindTooltip(esc(p.name), { permanent: true, direction: 'top', className: 'letter-tip', offset: [0, -6] });
    };
    end(a, 'from'); end(b, 'to');
    // an arrowhead two-thirds of the way along, pointing the way the letter went
    const [p1, p2] = [pts[21], pts[23]], ang = Math.atan2(-(p2[0] - p1[0]), (p2[1] - p1[1]) * Math.cos(p1[0] * Math.PI / 180)) * 180 / Math.PI;
    L.marker(pts[22], { interactive: false, icon: L.divIcon({ className: 'letter-arrow', html: `<span style="transform:rotate(${ang}deg)">➤</span>`, iconSize: [18, 18] }) }).addTo(letterLine);
    if (wide) { // both ends in view, in the part of the map the sheet leaves free
      // Only Edit lays the sheet over the right side of the map.
      const w = map.getSize().x;
      const sheet = D.editing ? (o.querySelector('.sheet')?.offsetWidth || w / 2) : 0;
      map.stop();
      map.flyToBounds(L.latLngBounds([[a.lat, a.lon], [b.lat, b.lon]]), { paddingTopLeft: [60, 90], paddingBottomRight: [Math.min(sheet + 60, w * 0.7), 60], maxZoom: 8, duration: reduce ? 0 : 0.7 });
    }
  }
  // ---------- secondary literature: the passage, large, with its citation as a footnote ----------
  function openLit(st) {
    const e = st.e, o = $('overlay');
    o.innerHTML = `<article class="lit" role="dialog" aria-modal="false" aria-label="Secondary literature"><button class="ov-close" aria-label="Close">×</button>
      ${Cards.lit(e, D.editing ? ` <label class="ptoggle" title="Shortcut: L"><input type="checkbox" class="lit-in" ${inShow(e) ? 'checked' : ''}> in the presentation</label>` : '')}
      ${D.editing && e.note ? `<p class="ov-note">${rich(e.note)}</p>` : ''}
      ${D.editing ? `<p class="ov-edit"><a href="${editHref('quotes', e.id)}">edit</a></p>` : ''}</article>`;
    o.querySelector('.ov-close').onclick = closeOverlay;
    o.onclick = ev2 => { if (ev2.target === o) closeOverlay(); };
    const lit = o.querySelector('.lit');
    lit.classList.toggle('out', !inShow(e));
    const box = o.querySelector('.lit-in');
    if (box) box.onchange = () => setPresent(e, 'quotes', box.checked).then(() => lit.classList.toggle('out', !inShow(e))).catch(() => { box.checked = !box.checked; });
    o.hidden = false;
  }
  // Edit: put an entry into the presentation or take it out, there and then.
  function setPresent(e, type, on) {
    return fetch(D.presentUrl.replace('/quotes/0/', `/${type}/${e.id}/`), { method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ on }) }).then(r => { if (!r.ok) throw r; return r.json(); })
      .then(j => { e.present = j.present; document.querySelector(`#tracks [data-k="${type}${e.id}"]`)?.classList.toggle('out', !j.present); });
  }
  // L toggles the secondary lit on screen in or out of the presentation.
  document.addEventListener('keydown', ev => {
    if ((ev.key === 'l' || ev.key === 'L') && !ev.metaKey && !ev.ctrlKey && !ev.target.closest('input:not([type=checkbox]),textarea,select')) {
      const box = document.querySelector('#overlay:not([hidden]) .lit-in'); if (box) { box.checked = !box.checked; box.onchange(); }
    }
  });
  const letterById = id => D.tracks.letters.find(l => l.id === id);

  // A publication opens like a book: the title page on the left (pictures), the text on the right.
  // A book can have contents: parts (chapters, sections), each with its own extracts and pictures. It opens at its
  // title page with the contents; → then turns to each part in turn (← back), before the presentation moves on.
  function openBook(st, closed, atEnd) { // atEnd: stepping back into it, so open at its last part
    const e = st.e, o = $('overlay'), parts = e.parts || [];
    const inside = (e.letters || []).map(letterById).filter(Boolean); // letters about this book open inside it
    const here = locate(e.a), place = here?.kind === 'at' ? here.s.place : here?.kind === 'travel' ? here.from.place : '';
    const hasPictures = (e.images || []).length > 0;
    o.innerHTML = `<article class="book${closed ? ' closed' : ''}${hasPictures ? '' : ' single'}" role="dialog" aria-modal="false" aria-label="${esc(e.title)}" data-page="0" data-pages="${parts.length}">
      <button class="bk-close ov-close" aria-label="Close">×</button>
      <div class="bk-cover" role="button" tabindex="0" aria-label="Open"><div class="ct">${esc(e.title)}</div><div class="ca">${esc(D.name || '')}</div><div class="cy">${esc(e.when)}</div></div>
      ${hasPictures ? `<section class="bk-page bk-left"><figure class="bk-plate"><div class="frame"><img alt=""></div><figcaption></figcaption></figure><div class="bk-thumbs" aria-label="Pictures"></div></section>` : ''}
      <section class="bk-page bk-right"></section></article>`;
    const book = o.querySelector('.book'), cover = book.querySelector('.bk-cover');
    const of = Cards.ofPart;

    // The pictures on the left-hand page: the title page first, then numbered figures; click one for full screen.
    let shown = [], at = 0;
    function pictures(imgs) {
      if (!hasPictures) return;
      shown = imgs.length ? imgs : (e.images || []).filter(im => im.titlePage).slice(0, 1); // nothing for this part: the title page
      const figs = shown.filter(im => !im.titlePage).length;
      const label = (im, i) => im.titlePage ? '<span class="n">Title page</span>'
        : figs > 1 ? `<span class="n">Fig. ${i + 1 - (shown[0].titlePage ? 1 : 0)}</span>` : '';
      const show = i => {
        at = i; const im = shown[i];
        book.querySelector('.bk-plate').classList.toggle('tp', !!im.titlePage);
        book.querySelector('.bk-plate img').src = im.url;
        book.querySelector('.bk-plate img').alt = im.caption || (im.titlePage ? 'Title page' : '');
        const cap = im.titlePage && /^title[ -]?page$/i.test((im.caption || '').trim()) ? '' : esc(im.caption || '');
        book.querySelector('.bk-plate figcaption').innerHTML = label(im, i) + cap + Cards.credit(im);
        book.querySelectorAll('.bk-thumb').forEach(b => b.classList.toggle('on', +b.dataset.i === i));
      };
      book.querySelector('.bk-left').classList.toggle('empty', !shown.length);
      book.querySelector('.bk-thumbs').innerHTML = shown.length > 1 ? shown.map((im, i) =>
        `<button class="bk-thumb${im.titlePage ? ' tp' : ''}" data-i="${i}" title="${esc(im.titlePage ? 'Title page' : im.caption || '')}"><img src="${esc(im.url)}" alt="${esc(im.caption || '')}"></button>`).join('') : '';
      book.querySelectorAll('.bk-thumb').forEach(b => b.onclick = () => show(+b.dataset.i));
      if (shown.length) show(0);
    }
    book.querySelector('.bk-plate img')?.addEventListener('click', () => window.Lightbox?.open(shown, at)); // full screen, from the one showing

    // Page 0: the title, the contents, what belongs to the book as a whole. Page k: part k.
    function turn(k) {
      book.dataset.page = k;
      const right = book.querySelector('.bk-right'), part = parts[k - 1];
      right.classList.remove('turn'); void right.offsetWidth; right.classList.add('turn');
      if (!part) {
        pictures(book.pageImgs = of(e.images, null));
        right.innerHTML = `${Cards.bookFront(e, { name: D.name, place })}
          ${D.editing && e.note ? `<p class="bk-private">${rich(e.note)}</p>` : ''}
          ${inside.length ? `<div class="bk-letters"><h2>${inside.length > 1 ? 'Letters' : 'A letter'}</h2>${inside.map(l =>
            `<details class="bk-letter"><summary><span class="who">${esc(l.title)}${l.place ? `, ${esc(l.place)}` : ''}</span> <span class="when">${esc(l.when)}</span>${l.caption ? `<span class="cap">${rich(l.caption)}</span>` : ''}</summary>
             <div class="sheet in-book" data-letter="${l.id}">${letterSheet(l, true)}</div></details>`).join('')}</div>` : ''}
          ${D.editing && e.reference ? `<p class="src">${rich(e.reference)}</p>` : ''}
          ${D.editing ? `<p class="ov-edit">${e.url ? `<a href="${esc(e.url)}" rel="noopener">link</a> · ` : ''}<a href="${editHref(st.kind, e.id)}">edit</a></p>` : ''}`;
        right.querySelectorAll('[data-letter]').forEach(el => wireThumbs(el, letterById(+el.dataset.letter)?.images || []));
      } else {
        pictures(book.pageImgs = of(e.images, part.id));
        right.innerHTML = Cards.bookPart(e, k);
      }
      right.scrollTop = 0;
      right.querySelectorAll('button[data-page]').forEach(b => b.onclick = () => turn(+b.dataset.page));
    }
    book.turn = turn;
    turn(atEnd ? parts.length : 0);
    o.querySelector('.bk-close').onclick = closeOverlay;
    cover.onclick = () => openCover(book);
    cover.onkeydown = ev2 => { if (ev2.key === 'Enter' || ev2.key === ' ') { ev2.preventDefault(); ev2.stopPropagation(); openCover(book); } };
    o.onclick = ev2 => { if (ev2.target === o) closeOverlay(); };
    o.hidden = false;
    if (closed) cover.focus({ preventScroll: true });
  }
  function openCover(book) { book.classList.remove('closed'); }
  function closeOverlay() { $('overlay').hidden = true; $('overlay').classList.remove('with-way'); $('tl').classList.remove('reading-book'); letterLine.clearLayers(); }

  return { openOverlay, closeOverlay, openCover };
};
