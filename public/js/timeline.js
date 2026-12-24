// The map timeline. Data comes from the page as decimal years:
// every entry has a (start) and b (end of the period its date names).
// Two modes. Present (D.editing false) steps through places, life events, letters, books and, if switched on for
// this window, secondary lit; each opens over the map. Edit (D.editing true) adds notes, sources, and edit and add links.
(() => {
  const el = document.getElementById('tl-data');
  if (!el) return;
  const D = JSON.parse(el.textContent), $ = id => document.getElementById(id);
  let orderMode = 'narrative';
  try { if (D.editing && localStorage.getItem('timeline-letter-order') === 'events') orderMode = 'events'; } catch (e) {}
  D.letterOrder = orderMode;
  if (orderMode === 'narrative') {
    for (const l of D.tracks.letters) { D.t0 = Math.min(D.t0, l.displayA ?? l.a); D.t1 = Math.max(D.t1, l.displayB ?? l.b); }
  }
  const letterStart = e => orderMode === 'narrative' ? (e.displayA ?? e.a) : (e.sa ?? e.a);
  const letterEnd = e => orderMode === 'narrative' ? (e.displayB ?? e.b) : e.b;
  const TRACKS = { locations: 'Places', events: 'Life events', letters: 'Letters', publications: 'Publications', quotes: 'Secondary lit', documents: 'Documents' };
  const L_ = D.tracks.locations, EPS = 1e-6;
  const STAYS = L_.filter(s => !s.elsewhere); // where the person was; the others are places in the story they weren't at
  const inShow = e => e.present !== false; // the entry's "in the presentation" tick box
  if (!D.editing) for (const type of ['events', 'letters', 'publications', 'quotes', 'documents']) D.tracks[type] = D.tracks[type].filter(inShow);
  const { esc, rich } = window.Cards; // the cards themselves are in cards.js, shared with the form preview
  const yr = t => String(Math.floor(t));
  let t = D.t0;

  // ---------- where is the subject at time t ----------
  // A visit wins over a home base; otherwise the stay that started most recently.
  // Between stays the position moves in a straight line from the end of one to the start of the next.
  function locate(t) {
    const here = STAYS.filter(s => t >= s.a && t < s.b);
    if (here.length) {
      const s = here.find(s => s.visit) || here.reduce((x, y) => (y.a > x.a ? y : x));
      return { kind: 'at', s, group: here.filter(x => x.visit === s.visit && x.a === s.a && x.b === s.b), lat: s.lat, lon: s.lon };
    }
    const prev = STAYS.filter(s => s.b <= t).sort((x, y) => y.b - x.b)[0];
    const next = STAYS.filter(s => s.a > t).sort((x, y) => x.a - y.a)[0];
    if (!prev && !next) return null;
    if (!prev) return { kind: 'before', s: next, group: [next], lat: next.lat, lon: next.lon };
    if (!next) return { kind: 'after', s: prev, group: [prev], lat: prev.lat, lon: prev.lon };
    const f = (t - prev.b) / (next.a - prev.b);
    return { kind: 'travel', from: prev, to: next, lat: prev.lat + (next.lat - prev.lat) * f, lon: prev.lon + (next.lon - prev.lon) * f };
  }

  // ---------- map ----------
  const map = window.createBaseMap(D);
  const SIDES = { right: [7, 0], left: [-7, 0], top: [0, -7], bottom: [0, 7] };
  const dots = L_.map(s => L.circleMarker([s.lat, s.lon], { radius: s.visit ? 5 : 6, className: 'stg' + (s.elsewhere ? ' away' : s.visit ? ' v' : '') })
    .bindTooltip(esc(s.place), { permanent: true, opacity: 1, direction: SIDES[s.label] ? s.label : 'right', offset: SIDES[s.label] || SIDES.right, className: 'lbl' })
    .on('click', () => toPlace(s)).addTo(map));
  const awayLine = L.polyline([], { className: 'away-way', interactive: false }).addTo(map); // from where the person is to a place elsewhere
  const route = L.polyline([], { className: 'route', interactive: false }).addTo(map);
  if (L_.length) {
    map.fitBounds(L.latLngBounds(L_.map(s => [s.lat, s.lon])).pad(0.15)); // start with the whole life
  } else map.setView([49, 11], 4);
  // Zoom to a step: the place (or group of places) plus the previous home, so you see where he came from.
  // Between stays: both ends of the journey. Never closer than zoom 8, so there is always some context.
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  // Reserve space in the camera framing only. The map itself stays full width.
  function placePadding() {
    const { x: width, y: height } = map.getSize();
    const margin = Math.min(70, width / 10), vertical = Math.min(70, height / 5);
    const picture = $('place-pics');
    const edge = picture.hidden ? 0 : picture.getBoundingClientRect().right - $('map').getBoundingClientRect().left;
    const left = Math.min(width * 0.72, Math.max(width / 3 + margin, edge + 18));
    return { paddingTopLeft: [left, vertical], paddingBottomRight: [margin, vertical] };
  }
  // Include every highlighted city, even when a letter is shown on a different date.
  function mainCities(loc = locate(t)) {
    const cities = loc?.kind === 'travel' ? [loc.from, loc.to] : loc?.group || [];
    return away ? [away, ...(placed(loc) ? cities : [])] : cities;
  }

  // Leaflet padding only applies to the target bounds. Check actual screen positions
  // after zoom snapping, resizing and manual pans, including left-facing names.
  function cityOverflow() {
    const boundary = map.getSize().x / 3 + 12;
    const origin = $('map').getBoundingClientRect().left;
    let overflow = 0;
    for (const city of mainCities()) {
      const x = map.latLngToContainerPoint([city.lat, city.lon]).x;
      const label = dots[L_.indexOf(city)].getTooltip()?.getElement()?.getBoundingClientRect();
      overflow = Math.max(overflow, boundary - x, label?.width ? boundary - label.left + origin : 0);
    }
    return Math.ceil(overflow);
  }
  function fitScene(bounds, opts, animate) {
    map.stop();
    // A flight starting with the new city under the caption would expose it there.
    if (animate && !cityOverflow()) map.flyToBounds(bounds, { ...opts, duration: 0.7 });
    else map.fitBounds(bounds, { ...opts, animate: false });
  }
  function frame(loc, animate = !reduce) {
    if (!loc && !away) return;
    let pts;
    if (away || loc.kind === 'travel') pts = mainCities(loc);
    else {
      // the last home base before this one (a visit counts from the home it left)
      const from = loc.kind === 'at' ? stops.filter(x => !x.visit && x.a < loc.s.a).pop() : null;
      pts = [...loc.group, ...(from ? [from] : [])];
    }
    // "How much of the map to show" on the place's form: each step wider doubles it.
    const out = Math.max(0, ...(away ? [away] : loc.group || []).map(s => s.zoomOut || 0));
    const b = L.latLngBounds(pts.map(p => [p.lat, p.lon])).pad((2 ** out - 1) / 2);
    const opts = { ...placePadding(), maxZoom: 8 - out };
    fitScene(b, opts, animate);
  }
  const labels = () => $('map').classList.toggle('nolabels', map.getZoom() < 5.5);
  map.on('zoomend', labels); labels();

  // ---------- tracks ----------
  const span = D.t1 - D.t0, pc = x => ((x - D.t0) / span * 100).toFixed(3) + '%';
  const progress = $('time-progress'), progressFill = progress.querySelector('span');
  // The public and folded timelines show only the progress bar.
  for (const e of D.tracks.events) {
    if (e.kind !== 'wedding') continue;
    const ring = document.createElement('i');
    ring.className = 'wedding-ring';
    ring.setAttribute('aria-hidden', 'true');
    ring.textContent = '💍';
    ring.title = e.when + ': ' + e.title;
    ring.style.left = span ? pc(e.a) : '0%';
    progress.append(ring);
  }
  const counter = $('progress-year');
  function showYear() {
    const year = yr(t);
    counter.hidden = onEmpire();
    progress.setAttribute('aria-valuetext', onEmpire() ? 'Overview' : year);
    const previous = counter.lastElementChild;
    if (onEmpire()) { counter.replaceChildren(); return; }
    if (previous?.textContent === year) return;
    const next = document.createElement('span');
    next.textContent = year;
    counter.replaceChildren(next);
    if (!previous || reduce || !next.animate) return;
    // Roll in the direction of travel, discarding any interrupted outgoing year.
    const delta = Number(year) > Number(previous.textContent) ? 100 : -100;
    counter.prepend(previous);
    previous.getAnimations().forEach(a => a.cancel());
    const timing = { duration: 180, easing: 'ease-out' };
    previous.animate({ transform: ['none', `translateY(${-delta}%)`] }, timing).onfinish = () => previous.remove();
    next.animate({ transform: [`translateY(${delta}%)`, 'none'] }, timing);
  }
  const byKey = {};
  const orderControl = $('letter-order');
  if (orderControl) {
    orderControl.value = orderMode;
    orderControl.addEventListener('change', () => {
      try { localStorage.setItem('timeline-letter-order', orderControl.value); } catch (e) {}
      location.reload();
    });
  }
  $('tracks').innerHTML = Object.entries(TRACKS).map(([type, name]) => {
    const items = D.tracks[type];
    const marks = items.map(e => {
      byKey[type + e.id] = e;
      const a = type === 'letters' ? letterStart(e) : e.a, b = type === 'letters' ? letterEnd(e) : e.b;
      const w = Math.max(0, (Math.min(b, D.t1) - Math.max(a, D.t0)) / span * 100);
      const wedding = type === 'events' && e.kind === 'wedding';
      return `<button class="m ${type === 'locations' && e.elsewhere ? 'away' : type === 'locations' && e.visit ? 'v' : ''} ${inShow(e) ? '' : 'out'}" data-k="${type}${e.id}" title="${esc(e.when + ': ' + e.title)}"
        style="left:${pc(Math.max(a, D.t0))};width:max(${type === 'locations' ? 4 : 3}px,${w.toFixed(3)}%)">${wedding ? '<span class="wedding-ring" aria-hidden="true">💍</span>' : ''}</button>`;
    }).join('');
    return `<div class="track t-${type}"><span class="tname">${name} <span class="muted">${items.length}</span></span><div class="lane">${marks}</div></div>`;
  }).join('');
  // Year labels under the tracks.
  function yearLabels(el) {
    const room = Math.max(2, el.clientWidth / 52);
    const step = [1, 2, 5, 10, 20, 25, 50, 100, 200, 500].find(s => span / s <= room) || 1000;
    let h = '';
    for (let y = Math.ceil(D.t0 / step) * step; y <= D.t1; y += step) h += `<span style="left:${pc(y)}">${y}</span>`;
    el.innerHTML = h;
  }
  function ticks() { yearLabels($('ticks')); }
  new ResizeObserver(() => { ticks(); map.invalidateSize(); }).observe($('controls'));


  // Present follows Settings. Only the Edit map can override it for this tab.
  let quotesOn = D.presentQuotes;
  const qs = $('quotes-on');
  if (qs) {
    const LIT_KEY = 'timeline-lit-' + location.pathname;
    try {
      const choice = sessionStorage.getItem(LIT_KEY);
      if (choice !== null) quotesOn = choice === '1';
    } catch (e) {}
    qs.checked = quotesOn;
    qs.addEventListener('change', () => { // the steps change, so start again at this date
      try { sessionStorage.setItem(LIT_KEY, qs.checked ? '1' : '0'); } catch (e) {}
      location.hash = onEmpire() ? 'empire' : away ? 'locations' + away.id : t.toFixed(3); location.reload();
    });
  }
  if (!quotesOn) { const tq = document.querySelector('.track.t-quotes'); if (tq) tq.hidden = true; }

  // ---------- minimise the timeline bar (remembered in this browser) ----------
  const setFold = folded => {
    $('tl').classList.toggle('folded', folded);
    ticks();
    $('fold').textContent = folded ? '▴' : '▾';
    $('fold').title = folded ? 'Show the timeline' : 'Minimise the timeline';
    $('fold').setAttribute('aria-expanded', String(!folded));
    setTimeout(() => map.invalidateSize(), 50);
  };
  let folded = false;
  try { folded = localStorage.getItem('timeline-folded') === '1'; } catch (e) {}
  setFold(folded);
  $('fold').onclick = () => {
    folded = !folded; setFold(folded);
    try { localStorage.setItem('timeline-folded', folded ? '1' : '0'); } catch (e) {}
  };

  $('tracks').addEventListener('click', e => {
    const b = e.target.closest('button[data-k]'); if (!b) return;
    // Edit map: a mark opens that entry's form (and saving comes back here). Present: it jumps there.
    const [, type, id] = b.dataset.k.match(/^([a-z]+)(\d+)$/) || [];
    if (D.editing && D.editUrls && type) { location.href = editHref(type, +id); return; }
    const j = steps.findIndex(st => st.key === b.dataset.k);
    if (j >= 0 && steps[j].kind !== 'place') return go(j);
    toPlace(byKey[b.dataset.k]);
  });

  // ---------- caption ----------
  const age = (a, b) => {
    if (D.born == null || b < D.born) return '';
    const g = x => Math.max(0, Math.floor(x - D.born + 1e-9)), g1 = g(a), g2 = g(b);
    return ` · age ${g1 === g2 ? g1 : g1 + '–' + g2}`;
  };
  const editHref = (type, id) => D.editUrls[type].replace('/0/edit', '/' + id + '/edit');
  // Edit mode: a link to each place in view, after the date in the caption.
  const editLine = g => !D.editing ? '' : ' <span class="edits">' + (g.length === 1
    ? `<a href="${editHref('locations', g[0].id)}">edit</a>`
    : 'edit ' + g.map(x => `<a href="${editHref('locations', x.id)}">${esc(x.place)}</a>`).join(' · ')) + '</span>';

  // ---------- stepping: places, life events, letters, books and (if on) secondary lit, in date order ----------
  const stops = (() => { const seen = new Set();
    return [...STAYS].sort((x, y) => x.a - y.a).filter(s => { const k = `${s.visit}:${s.a}:${s.b}`; return seen.has(k) ? false : seen.add(k); }); })();
  const ORDER = { place: 0, events: 1, letters: 2, publications: 3, quotes: 4, documents: 5 };
  const steps = [
    ...stops.map(s => ({ kind: 'place', a: s.a, s, key: 'locations' + s.id })),
    ...L_.filter(s => s.elsewhere).map(s => ({ kind: 'place', a: s.sa ?? s.a, s, key: 'locations' + s.id })),
    ...D.tracks.events.filter(inShow).map(e => ({ kind: 'events', a: e.sa ?? e.a, e, key: 'events' + e.id })),
    ...D.tracks.letters.filter(e => inShow(e) && !(e.publicationId && D.tracks.publications.some(p => p.id === e.publicationId && inShow(p)))).map(e => ({ kind: 'letters', a: letterStart(e), e, key: 'letters' + e.id })),
    ...D.tracks.publications.filter(inShow).map(e => ({ kind: 'publications', a: e.sa ?? e.a, e, key: 'publications' + e.id })),
    // Edit, switched on: every passage is a step, so one left out can be switched back in from the map.
    ...(quotesOn ? D.tracks.quotes.filter(e => D.editing || inShow(e)) : []).map(e => ({ kind: 'quotes', a: e.sa ?? e.a, e, key: 'quotes' + e.id })),
    ...D.tracks.documents.filter(inShow).map(e => ({ kind: 'documents', a: e.sa ?? e.a, e, key: 'documents' + e.id })),
  ].sort((x, y) => Math.round((x.a - y.a) * 1e8) || ((x.e ?? x.s).pos ?? 0) - ((y.e ?? y.s).pos ?? 0) || ORDER[x.kind] - ORDER[y.kind] || (x.e?.id ?? 0) - (y.e?.id ?? 0)); // (a: where it falls; same date: the order set by dragging on the Edit page)
  // Present opens on the whole Holy Roman Empire (as in borders1600.json), before the first place.
  const EMPIRE = L.latLngBounds([45.2, 5.3], [54.7, 19]);
  if (!D.editing && steps.length) steps.unshift({ kind: 'empire', a: -Infinity, key: 'empire' });
  let si = -1; // the current step
  // The place elsewhere on show, if the step is one. The person stays where they are then (locate), and the caption, the
  // pictures and the things to show are that place's.
  let away = null;
  const placed = loc => loc?.kind === 'at' || loc?.kind === 'travel'; // not before the first stay or after the last
  const sceneOf = (s, t) => s?.elsewhere ? { kind: 'at', s, group: [s] } : locate(t);
  const scene = () => sceneOf(away, t);
  const onEmpire = () => steps[si]?.kind === 'empire';
  function frameEmpire(animate) {
    const opts = { padding: [30, 30] };
    animate && !reduce ? map.flyToBounds(EMPIRE, { ...opts, duration: 0.7 }) : map.fitBounds(EMPIRE, { ...opts, animate: false });
  }
  function showEmpire(animate) {
    closeOverlay(false); setT(D.t0); // the tracks wait at the start; nowhere in particular is marked on the map
    dots.forEach(d => { d.getElement()?.classList.remove('on', 'prev'); d.getTooltip()?.getElement()?.classList.add('ahead'); });
    route.setLatLngs([]); placeCard(null);
    $('caption').innerHTML = Cards.placeCaption('The Holy Roman Empire', 'c. 1600', '');
    history.replaceState(null, '', '#empire'); // so a reload opens here again
    frameEmpire(animate);
  }
  function reframePlace() {
    if (!$('overlay').hidden || onEmpire()) return;
    frame(locate(t), false);
  }
  let correcting = false;
  map.on('moveend', () => {
    if (correcting || onEmpire()) return;
    const dx = cityOverflow();
    if (!dx) return;
    correcting = true;
    try { map.panBy([-dx, 0], { animate: false }); }
    finally { correcting = false; }
  });
  map.on('resize', () => {
    if (onEmpire()) frameEmpire(false);
    else {
      frame(locate(t), false);
      if (!$('overlay').hidden && steps[si]?.kind === 'letters') drawLetterWay(steps[si].e, false);
    }
  });
  // A new picture can become wider after it loads, particularly on phones.
  new ResizeObserver(() => {
    const picture = $('place-pics');
    if (picture.hidden || !$('overlay').hidden || onEmpire()) return;
    const edge = picture.getBoundingClientRect().right - $('map').getBoundingClientRect().left;
    if (edge + 18 > map.getSize().x / 3 + Math.min(70, map.getSize().x / 10)) reframePlace();
  }).observe($('place-pics'));

  function go(j) {
    if (j < 0 || j >= steps.length) return;
    const fwd = si + 1, back = j === si - 1;
    si = j;
    const st = steps[j], opening = fwd === 0;
    away = st.s?.elsewhere ? st.s : null;
    placeAt = st.kind === 'place'
      ? (back ? placeCardCount(sceneOf(st.s, st.a + EPS)) - 1 : -1) // arrive with only the place visible; ← returns to its last card
      : -1;
    $('map').classList.toggle('empire', onEmpire());
    if (onEmpire()) showEmpire(!opening);
    else if (st.kind === 'place') { closeOverlay(false); setT(st.a + EPS, 'frame'); }
    else { setT(st.a + EPS, 'frame'); openOverlay(st, { closed: !D.editing && st.kind === 'publications' && j === fwd, back }); }
    showPos(); quickEditLink();
  }
  // Present on the edit link: "edit" in the corner of the step on screen (E does the same), and back here afterwards.
  const quickHref = st => {
    if (st.kind === 'empire') return null;
    const [type, id] = st.kind === 'place' ? ['locations', st.s.id] : [st.kind, st.e.id];
    return D.editUrls ? editHref(type, id) : null; };
  function quickEditLink() {
    if (D.editing || !D.editUrls) return; // Edit has its own links on each card
    const st = steps[si], href = st && quickHref(st);
    let a = $('quick-edit');
    if (!a) { a = document.createElement('a'); a.id = 'quick-edit'; a.className = 'quick-edit'; a.textContent = 'edit'; a.title = 'Edit this (E)'; $('mapbox').append(a); }
    a.hidden = !href; if (href) a.href = href;
  }
  if (!D.editing && D.editUrls) document.addEventListener('keydown', ev => {
    if ((ev.key === 'e' || ev.key === 'E') && !ev.metaKey && !ev.ctrlKey && !ev.target.closest('input:not([type=checkbox]),textarea,select')) {
      const href = steps[si] && quickHref(steps[si]); if (href) location.href = href;
    }
  });
  // A click on a place (its dot, or its mark on the track) goes to that place's own step, not to whatever else
  // shares its date (secondary lit about Linz, say), so the edit button then edits the place.
  function toPlace(s) {
    go(steps.findIndex(({ kind, s: x }) => kind === 'place' && (x === s // or the stay it shares its dates with
      || (!s.elsewhere && !x.elsewhere && x.a === s.a && x.b === s.b && x.visit === s.visit))));
  }
  // Opened at a date: the current step is the last one at or before it.
  function syncStep() {
    si = steps.reduce((k, st, j) => (st.a <= t + 1e-9 ? j : k), -1);
    $('map').classList.toggle('empire', onEmpire());
    placeAt = -1; showPlace(locate(t));
    closeOverlay(false); reframePlace(); showPos(); quickEditLink();
  }
  function showPos() {
    $('pos').textContent = steps.length ? `${si + 1} of ${steps.length}` : '';
    $('prev').disabled = si <= 0;
    // The final stop can still contain cards, book pages or pictures.
    const book = openBookOnScreen();
    $('next').disabled = si >= steps.length - 1
      && !(atPlace() && placeAt < placeCardCount(scene()) - 1)
      && !(book && (book.classList.contains('closed') || +book.dataset.page < +book.dataset.pages))
      && !(picturesOn() && pictureView().imgs.length);
  }
  // A closed book opens on the next click before the presentation moves on.
  // In a book: a closed cover opens first, then → and ← turn through its parts before the presentation moves on.
  const openBookOnScreen = () => document.querySelector('#overlay:not([hidden]) .book');
  // At a place: → shows each of its things in turn.
  const atPlace = () => steps[si]?.kind === 'place' && $('overlay').hidden;

  // Pictures full screen as the presentation goes on (Present, if the timeline's setting is on): after a card,
  // → shows each of its pictures full screen in turn, then moves on; ← goes back through them.
  const picturesOn = () => !D.editing && D.presentPictures !== false && window.Lightbox;
  function pictureView() { // the pictures of what's on screen now, and a key that changes when that changes
    const o = $('overlay'), st = steps[si];
    if (o.hidden) {
      if (st?.kind !== 'place') return { key: 'none', imgs: [] };
      const { own, things } = thingsAt(scene());
      const card = placeAt < 0 ? null : own.length && placeAt === 0 ? { imgs: own } : things[placeAt - (own.length ? 1 : 0)];
      return { key: `${si}:${placeAt}`, imgs: card?.imgs || [] };
    }
    const b = o.querySelector('.book');
    if (b) return { key: `${si}:book:${b.classList.contains('closed') ? 'c' : b.dataset.page}`, imgs: b.classList.contains('closed') ? [] : (b.pageImgs || []) };
    return { key: `${si}:card`, imgs: st?.e?.images || [] };
  }
  let picAt = -1, picKey = '';
  function stepPictures(dir) { // true if it moved through the pictures (so the step itself stays put)
    if (!picturesOn()) return false;
    const { key, imgs } = pictureView();
    if (key !== picKey) { picKey = key; picAt = -1; }
    const to = picAt + dir;
    if (dir > 0 && to < imgs.length) { picAt = to; Lightbox.isOpen ? Lightbox.show(to) : Lightbox.open(imgs, to, { step: d => (d > 0 ? next() : prev()), onClose: () => { picAt = -1; } }); return true; }
    if (dir < 0 && picAt >= 0) { picAt = to; to < 0 ? Lightbox.close() : Lightbox.show(to); return true; }
    if (picAt >= 0) { Lightbox.close(); picAt = -1; } // past the last one: on to the next step
    return false;
  }
  function next() {
    if (stepPictures(1)) return;
    const b = openBookOnScreen();
    if (b?.classList.contains('closed')) { openCover(b); return showPos(); }
    if (b && +b.dataset.page < +b.dataset.pages) { b.turn(+b.dataset.page + 1); return showPos(); }
    if (atPlace() && placeAt < placeCardCount(scene()) - 1) { placeAt++; showPlace(scene()); return showPos(); }
    go(si + 1);
  }
  function prev() {
    if (stepPictures(-1)) return;
    const b = openBookOnScreen();
    if (b && !b.classList.contains('closed') && +b.dataset.page > 0) { b.turn(+b.dataset.page - 1); return showPos(); }
    if (atPlace() && placeAt >= 0) { placeAt--; showPlace(scene()); return showPos(); }
    go(si - 1);
  }
  $('prev').onclick = prev; $('next').onclick = next;
  document.addEventListener('keydown', e => {
    if (e.target.closest('input:not([type=range]):not([type=checkbox]),textarea,select') || e.metaKey || e.ctrlKey) return;
    // ← → and a presentation clicker's PageDown / PageUp step; F toggles fullscreen.
    const NEXT = ['ArrowRight', 'PageDown'], PREV = ['ArrowLeft', 'PageUp'];
    if (NEXT.includes(e.key) || PREV.includes(e.key)) { e.preventDefault(); NEXT.includes(e.key) ? next() : prev(); }
    if (e.key === 'f' || e.key === 'F') toggleFullscreen();
    if (e.key === 'Escape') closeOverlay();
  });

  // ---------- fullscreen: just the map and the step controls ----------
  // Present already has the fullscreen layout; the button only hides the browser around it.
  function toggleFullscreen() {
    if (document.fullscreenElement) document.exitFullscreen();
    else document.documentElement.requestFullscreen?.().catch(() => D.editing && document.body.classList.toggle('fs'));
  }
  $('fs').onclick = toggleFullscreen;
  document.addEventListener('fullscreenchange', () => {
    if (D.editing) document.body.classList.toggle('fs', !!document.fullscreenElement);
    setTimeout(() => map.invalidateSize(), 100);
  });

  const { openOverlay, closeOverlay, openCover, drawLetterWay } = window.createOverlays({
    D, $, map, locate, reduce, age, EPS, editHref, inShow, reframePlace, mainCities, fitScene,
  });

  // ---------- what's shown at a place: its own pictures, then each of its things to show ----------
  // A stay can have things to show (his calendar, the school), each with a caption and its own pictures. In Present the
  // place comes first, with pictures of the place itself; → then shows each thing in turn (← back), and then moves on.
  // They sit on the map in a card below the caption; a click on a picture shows it full screen.
  let placeAt = 0; // 0: the place itself; k: its k-th thing
  function thingsAt(loc) {
    if (loc?.kind !== 'at') return { own: [], things: [] };
    const own = loc.group.flatMap(x => (x.images || []).filter(im => im.part == null));
    const things = loc.group.flatMap(x => (x.parts || []).map(p => ({ title: p.heading, caption: p.caption,
      imgs: (x.images || []).filter(im => im.part === p.id) })));
    return { own, things };
  }
  const placeCardCount = loc => { const { own, things } = thingsAt(loc); return (own.length ? 1 : 0) + things.length; };
  let cardKey = '';
  function placeCard(card) { // card: { title?, caption?, imgs }
    const box = $('place-pics'), imgs = card?.imgs || [];
    const key = card ? [card.title, card.caption, ...imgs.map(im => im.url)].join('|') : '';
    if (key === cardKey) return; // the same card: leave it (and which picture is showing) as it is
    cardKey = key;
    box.hidden = !card || (!imgs.length && !card.title);
    if (box.hidden) { box.innerHTML = ''; return; }
    box.innerHTML = `${card.title ? `<div class="pp-title">${rich(card.title)}</div>` : ''}${card.caption ? `<div class="pp-cap">${rich(card.caption)}</div>` : ''}
      ${imgs.length ? `<img class="main" alt=""><figcaption></figcaption>` : ''}${imgs.length > 1 ? `<div class="pp-thumbs">${imgs.map((im, i) =>
      `<button class="pp-thumb" data-i="${i}" title="${esc(im.caption || '')}"><img src="${esc(im.url)}" alt=""></button>`).join('')}</div>` : ''}`;
    box.classList.toggle('thing', !!card.title);
    if (!imgs.length) return;
    const show = i => {
      box.querySelector('img.main').src = imgs[i].url;
      box.querySelector('img.main').alt = imgs[i].caption || '';
      box.querySelector('figcaption').innerHTML = rich(imgs[i].caption || '') + Cards.credit(imgs[i]);
      box.querySelectorAll('.pp-thumb').forEach(b => b.classList.toggle('on', +b.dataset.i === i));
      box.dataset.at = i;
    };
    box.querySelector('img.main').onclick = () => window.Lightbox?.open(imgs, +box.dataset.at || 0);
    box.querySelectorAll('.pp-thumb').forEach(b => b.onclick = () => show(+b.dataset.i));
    show(0);
  }
  function showPlace(loc) {
    const { own, things } = thingsAt(loc);
    placeAt = Math.min(placeAt, (own.length ? 1 : 0) + things.length - 1);
    if (placeAt < 0) placeCard(null);
    else if (own.length && placeAt === 0) placeCard({ imgs: own });
    else placeCard(things[placeAt - (own.length ? 1 : 0)] || null);
    return things.length;
  }

  // ---------- render ----------
  function setT(x, mode) {
    t = Math.min(Math.max(x, D.t0), D.t1 - EPS);
    const heading = $('chapter');
    if (heading) {
      const chapter = !onEmpire() && D.chapters.filter(c => c.a <= t && t < c.b).slice(-1)[0];
      heading.textContent = chapter?.title ?? '';
      heading.hidden = !chapter;
    }
    const progressPc = span > 0 ? Math.max(0, Math.min(100, (t - D.t0) / span * 100)) : 0;
    progress.style.setProperty('--progress', `${progressPc}%`);
    showYear();
    progressFill.style.width = `${progressPc}%`;
    progress.setAttribute('aria-valuenow', String(Math.round(progressPc)));
    const loc = locate(t);
    let active = new Set(), when, where, links = '';
    if (!loc) {
      when = yr(t) + age(t, t); where = '';
      route.setLatLngs([]);
    } else if (loc.kind === 'travel') {
      when = (yr(loc.from.b - EPS) === yr(loc.to.a) ? yr(loc.to.a) : `${yr(loc.from.b - EPS)}–${yr(loc.to.a)}`) + age(loc.from.b - EPS, loc.to.a);
      where = `${loc.from.place} → ${loc.to.place}`;
      route.setLatLngs([[loc.from.lat, loc.from.lon], [loc.to.lat, loc.to.lon]]);
    } else {
      const g = loc.group, s = loc.s;
      when = s.when + age(s.a, s.b - EPS);
      where = g.map(x => x.place).join(', ');
      links = editLine(g);
      if (loc.kind === 'at') active = new Set(g.map(x => 'locations' + x.id));
      route.setLatLngs([]);
    }
    if (away) { // the date once, and no age: it isn't about the person
      when = away.when; where = away.place; links = editLine([away]);
      active.add('locations' + away.id);
    }
    awayLine.setLatLngs(away && placed(loc) ? [[loc.lat, loc.lon], [away.lat, away.lon]] : []);
    // Keep the destination prominent and the departure label subdued.
    const named = new Set(!loc || (away && !placed(loc)) ? [] : loc.kind === 'travel' ? [loc.from.id, loc.to.id] : loc.group.map(x => x.id));
    if (away) named.add(away.id);
    // Where he came from, in a lighter red: the previous home (a visit counts from the home it left),
    // or, between stays, the place he is leaving.
    const cameFrom = !loc || away ? null : loc.kind === 'travel' ? loc.from
      : loc.kind === 'at' ? stops.filter(x => !x.visit && x.a < loc.s.a).pop() : null;
    const prev = new Set(cameFrom ? L_.filter(x => x.a === cameFrom.a && x.b === cameFrom.b && x.visit === cameFrom.visit).map(x => x.id) : []);
    if (loc?.kind === 'travel') active.add('locations' + loc.to.id);
    L_.forEach((s, i) => {
      dots[i].getElement()?.classList.toggle('on', active.has('locations' + s.id));
      const previous = prev.has(s.id) && !active.has('locations' + s.id);
      dots[i].getElement()?.classList.toggle('prev', previous);
      const label = dots[i].getTooltip();
      label.getElement()?.classList.toggle('ahead', !named.has(s.id) && !previous);
      label.setOpacity(previous ? 0.5 : 1);
    });
    map.fire('placenameschange');
    const y0 = Math.floor(t);
    for (const b of $('tracks').querySelectorAll('button[data-k]')) {
      const e = byKey[b.dataset.k];
      const a = b.dataset.k.startsWith('letters') ? letterStart(e) : e.a, end = b.dataset.k.startsWith('letters') ? letterEnd(e) : e.b;
      b.classList.toggle('on', b.dataset.k.startsWith('locations') ? active.has(b.dataset.k) : a < y0 + 1 && end > y0);
    }
    $('tracks').style.setProperty('--now', pc(t));
    if (D.createUrls && $('add-letter')) $('add-letter').href = D.createUrls.letters.replace('year=9999', 'year=' + Math.floor(t)); // "+ Letter" in the year in view
    // Present keeps the date on the progress bar.
    const sc = scene(), caps = sc && sc.kind !== 'travel' ? [...new Set(sc.group.map(x => x.caption).filter(Boolean))] : [];
    $('caption').hidden = !D.editing && !where && !onEmpire();
    $('caption').innerHTML = Cards.placeCaption(where, D.editing ? when : '', caps.join(' · '), links, !!away);
    showPlace(sc);
    if (mode === 'frame') frame(loc);
    history.replaceState(null, '', '#' + (away ? 'locations' + away.id : t.toFixed(3)));
  }

  // Start at the step in the URL (#letters12, after editing it), or the date (#1613.5), else the first step.
  const fromHash = parseFloat(location.hash.slice(1)), atStep = steps.findIndex(st => st.key === location.hash.slice(1));
  if (atStep >= 0) go(atStep);
  else if (Number.isFinite(fromHash)) { setT(fromHash); syncStep(); }
  else if (steps.length) go(0);
  else setT(D.t0);
})();
