// The map timeline. Data comes from the page as decimal years:
// every entry has a (start) and b (end of the period its date names).
// Two modes: Present (D.editing false) shows only the date and place, letters and publications as overlays,
// and quotes if switched on. Edit (D.editing true) adds notes, sources, and edit and add links.
(() => {
  const el = document.getElementById('tl-data');
  if (!el) return;
  const D = JSON.parse(el.textContent), $ = id => document.getElementById(id);
  const TRACKS = { locations: 'Places', events: 'Life events', letters: 'Letters', publications: 'Publications', quotes: 'Secondary lit' };
  const L_ = D.tracks.locations, EPS = 1e-6;
  const inShow = e => e.present !== false; // the entry's "in the presentation" tick box
  if (!D.editing) for (const type of ['events', 'letters', 'publications', 'quotes']) D.tracks[type] = D.tracks[type].filter(inShow);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  const rich = s => esc(s).replace(/\*([^\s*](?:[^*]*[^\s*])?)\*/g, '<em>$1</em>') // *italics*
    .replace(/==([^=\n](?:[^=]*?[^=\n])?)==/g, '<mark>$1</mark>'); // ==highlight==
  const hl = s => /==[^=\n][^=]*?==/.test(s || '') ? ' has-hl' : ''; // a text with highlights fades the rest
  const yr = t => String(Math.floor(t));
  let t = D.t0;

  // ---------- where is the subject at time t ----------
  // A visit wins over a home base; otherwise the stay that started most recently.
  // Between stays the position moves in a straight line from the end of one to the start of the next.
  function locate(t) {
    const here = L_.filter(s => t >= s.a && t < s.b);
    if (here.length) {
      const s = here.find(s => s.visit) || here.reduce((x, y) => (y.a > x.a ? y : x));
      return { kind: 'at', s, group: here.filter(x => x.visit === s.visit && x.a === s.a && x.b === s.b), lat: s.lat, lon: s.lon };
    }
    const prev = L_.filter(s => s.b <= t).sort((x, y) => y.b - x.b)[0];
    const next = L_.filter(s => s.a > t).sort((x, y) => x.a - y.a)[0];
    if (!prev && !next) return null;
    if (!prev) return { kind: 'before', s: next, group: [next], lat: next.lat, lon: next.lon };
    if (!next) return { kind: 'after', s: prev, group: [prev], lat: prev.lat, lon: prev.lon };
    const f = (t - prev.b) / (next.a - prev.b);
    return { kind: 'travel', from: prev, to: next, lat: prev.lat + (next.lat - prev.lat) * f, lon: prev.lon + (next.lon - prev.lon) * f };
  }

  // ---------- map ----------
  const OSM = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
  const ESRI = 'Tiles © Esri';
  const dark = document.documentElement.dataset.theme === 'dark'; // only the CARTO base map needs it; the rest follows the CSS
  const esri = name => `https://server.arcgisonline.com/ArcGIS/rest/services/${name}/MapServer/tile/{z}/{y}/{x}`;
  // [url, attribution, highest zoom the tiles exist at]. Beyond that Leaflet enlarges the last level.
  const BASE = {
    osm: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png', OSM, 19],
    plain: [`https://{s}.basemaps.cartocdn.com/rastertiles/${dark ? 'dark' : 'light'}_nolabels/{z}/{x}/{y}{r}.png`, OSM + ' © <a href="https://carto.com/attributions">CARTO</a>', 19],
    'esri-terrain': [esri('World_Terrain_Base'), ESRI + ', USGS, NOAA', 13],
    'esri-relief': [esri('World_Shaded_Relief'), ESRI, 13],
    'esri-physical': [esri('World_Physical_Map'), ESRI + ', US National Park Service', 8],
    'esri-gray': [esri('Canvas/World_Light_Gray_Base'), ESRI, 16],
    topo: ['https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', OSM + ', SRTM | © OpenTopoMap (CC-BY-SA)', 17],
  };
  // Building slides: no animations, so each snapshot is of a map at rest.
  const map = L.map('map', { zoomSnap: 0.25, maxZoom: 12, ...(D.slides ? { fadeAnimation: false, zoomAnimation: false, markerZoomAnimation: false } : {}) });
  let geoReady = Promise.resolve();
  if (D.basemap === 'natural') geoReady = naturalEarth(map);
  else if (BASE[D.basemap]) {
    const [url, attribution, native] = BASE[D.basemap];
    L.tileLayer(url, { attribution, maxNativeZoom: native, maxZoom: 18, subdomains: 'abcd', detectRetina: false }).addTo(map);
  }
  // Natural Earth, drawn from GeoJSON files on this server (built by bin/build-basemap): no tiles, no names.
  function naturalEarth(map) {
    map.getContainer().classList.add('natural');
    map.attributionControl.addAttribution('<a href="https://www.naturalearthdata.com/">Natural Earth</a>');
    const pane = (name, z) => { map.createPane(name).style.zIndex = z; return name; };
    const geo = (file, style, paneName) => {
      const layer = L.geoJSON(null, { style, pane: paneName, interactive: false });
      layer.load = () => layer.loaded ||= fetch(`${D.geoBase}/${file}.json?v=${D.geoVersion}`).then(r => r.json()).then(j => layer.addData(j));
      return layer;
    };
    const land = geo('land', { className: 'ne-land', stroke: false, fillOpacity: 1 }, pane('ne-land', 201));
    const lakes = geo('lakes', { className: 'ne-water', stroke: false, fillOpacity: 1 }, pane('ne-lakes', 203));
    const rivers = geo('rivers', f => ({ className: 'ne-river', weight: f.properties.scalerank <= 4 ? 1.4 : f.properties.scalerank <= 7 ? 1 : 0.6 }), pane('ne-rivers', 204));
    const borders = geo('borders', { className: 'ne-border', weight: 0.8, dashArray: '3 3' }, pane('ne-borders', 205));
    const loads = [land, lakes, rivers].map(l => l.load().then(() => l.addTo(map)));
    // Relief: transparent shading tiles (bin/build-relief) between the land and the water. Whole world to
    // zoom 5; Europe and the Mediterranean to zoom 7, enlarged beyond that.
    const reliefPane = pane('ne-relief', 202);
    const tiles = `${D.tilesBase}/relief/{z}/{x}/{y}.webp?v=${D.reliefVersion}`;
    const relief = L.layerGroup(D.reliefVersion ? [
      L.tileLayer(tiles, { pane: reliefPane, maxNativeZoom: 5, maxZoom: 5.49, className: 'ne-relief' }),
      L.tileLayer(tiles, { pane: reliefPane, minNativeZoom: 6, maxNativeZoom: 7, minZoom: 5.5, maxZoom: 12,
        bounds: [[27, -25], [72, 50]], className: 'ne-relief' }),
    ] : []);
    if (D.reliefVersion) relief.addTo(map);
    borders.on('add', () => borders.load());
    const names = L.layerGroup(); // a stand-in: switching it toggles the place labels
    names.on('add', () => map.getContainer().classList.remove('hidenames')).on('remove', () => map.getContainer().classList.add('hidenames'));
    names.addTo(map);
    L.control.layers(null, { 'Place names': names, ...(D.reliefVersion ? { 'Relief': relief } : {}), 'Rivers': rivers, 'Lakes': lakes, 'Modern borders': borders }, { position: 'topright' }).addTo(map);
    return Promise.all(loads).catch(() => {});
  }
  const SIDES = { right: [7, 0], left: [-7, 0], top: [0, -7], bottom: [0, 7] };
  const dots = L_.map(s => L.circleMarker([s.lat, s.lon], { radius: s.visit ? 5 : 6, className: 'stg' + (s.visit ? ' v' : '') })
    .bindTooltip(esc(s.place), { permanent: true, direction: SIDES[s.label] ? s.label : 'right', offset: SIDES[s.label] || SIDES.right, className: 'lbl' })
    .on('click', () => { setT(s.a + EPS, 'frame'); syncStep(); }).addTo(map));
  const route = L.polyline([], { className: 'route', interactive: false }).addTo(map);
  if (L_.length) {
    map.fitBounds(L.latLngBounds(L_.map(s => [s.lat, s.lon])).pad(0.15)); // start with the whole life
  } else map.setView([49, 11], 4);
  // Zoom to a step: the place (or group of places) plus the previous home, so you see where he came from.
  // Between stays: both ends of the journey. Never closer than zoom 8, so there is always some context.
  const reduce = D.slides || matchMedia('(prefers-reduced-motion: reduce)').matches;
  const allBounds = L_.length ? L.latLngBounds(L_.map(s => [s.lat, s.lon])).pad(0.15) : null;
  function frame(loc) {
    if (!loc) return;
    let pts;
    if (loc.kind === 'travel') pts = [loc.from, loc.to];
    else {
      // the last home base before this one (a visit counts from the home it left)
      const from = loc.kind === 'at' ? stops.filter(x => !x.visit && x.a < loc.s.a).pop() : null;
      pts = [...loc.group, ...(from ? [from] : [])];
    }
    const b = L.latLngBounds(pts.map(p => [p.lat, p.lon]));
    const opts = { padding: [70, 70], maxZoom: 8 };
    reduce ? map.fitBounds(b, { ...opts, animate: false }) : map.flyToBounds(b, { ...opts, duration: 0.7 });
  }
  const labels = () => $('map').classList.toggle('nolabels', map.getZoom() < 5.5);
  map.on('zoomend', labels); labels();

  // ---------- tracks ----------
  const span = D.t1 - D.t0, pc = x => ((x - D.t0) / span * 100).toFixed(3) + '%';
  const byKey = {};
  $('tracks').innerHTML = Object.entries(TRACKS).map(([type, name]) => {
    const items = D.tracks[type];
    const marks = items.map(e => {
      byKey[type + e.id] = e;
      const w = Math.max(0, (Math.min(e.b, D.t1) - Math.max(e.a, D.t0)) / span * 100);
      return `<button class="m ${type === 'locations' && e.visit ? 'v' : ''} ${inShow(e) ? '' : 'out'}" data-k="${type}${e.id}" title="${esc(e.when + ': ' + e.title)}"
        style="left:${pc(Math.max(e.a, D.t0))};width:max(${type === 'locations' ? 4 : 3}px,${w.toFixed(3)}%)"></button>`;
    }).join('');
    return `<div class="track t-${type}"><span class="tname">${name} <span class="muted">${items.length}</span></span><div class="lane">${marks}</div></div>`;
  }).join('');
  // Year labels: under the tracks, and under the slider (shown when the timeline is minimised).
  function yearLabels(el) {
    const room = Math.max(2, el.clientWidth / 52);
    const step = [1, 2, 5, 10, 20, 25, 50, 100, 200, 500].find(s => span / s <= room) || 1000;
    let h = '';
    for (let y = Math.ceil(D.t0 / step) * step; y <= D.t1; y += step) h += `<span style="left:${pc(y)}">${y}</span>`;
    el.innerHTML = h;
  }
  function ticks() { yearLabels($('ticks')); }
  new ResizeObserver(() => { ticks(); map.invalidateSize(); }).observe($('controls'));

  Object.assign($('slider'), { min: D.t0, max: D.t1 - EPS });

  // ---------- quotes: Present shows them if the timeline's setting says so; Edit always does ----------
  // The switch on the Edit map saves the setting for everyone with the link.
  let quotesOn = !D.slides && (D.editing || D.presentQuotes); // the slides leave secondary lit to the reading script
  const qs = $('quotes-on');
  if (qs) qs.addEventListener('change', () => {
    const token = document.querySelector('meta[name=csrf-token]').content;
    fetch(qs.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ on: qs.checked }) }).catch(() => { qs.checked = !qs.checked; });
  });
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
    const j = steps.findIndex(st => st.key === b.dataset.k);
    if (j >= 0 && steps[j].kind !== 'place') return go(j);
    const it = byKey[b.dataset.k]; setT(it.a + EPS, 'frame', b.dataset.k); syncStep();
  });

  // ---------- card ----------
  const age = (a, b) => {
    if (D.born == null || b < D.born) return '';
    const g = x => Math.max(0, Math.floor(x - D.born + 1e-9)), g1 = g(a), g2 = g(b);
    return ` · age ${g1 === g2 ? g1 : g1 + '–' + g2}`;
  };
  const editHref = (type, id) => D.editUrls[type].replace('/0/edit', '/' + id + '/edit');
  const edit = (type, id) => D.editUrls ? ` <a class="edit" href="${editHref(type, id)}">edit</a>` : '';
  // A single line of edit links at the bottom of the card, not one after every name.
  const editLine = g => !D.editUrls ? '' : '<span class="edits">' + (g.length === 1
    ? `<a href="${editHref('locations', g[0].id)}">edit</a>`
    : 'Edit: ' + g.map(x => `<a href="${editHref('locations', x.id)}">${esc(x.place)}</a>`).join(' · ')) + '</span>';
  const ITEM = {
    events: e => `<b>${esc(e.title)}</b>${e.note ? ` — ${rich(e.note)}` : ''}`,
    letters: e => `<b>${esc(e.title)}</b>${e.summary ? ` — ${rich(e.summary)}` : ''}${e.reference ? ` <span class="src">${rich(e.reference)}</span>` : ''}${e.url ? ` <a href="${esc(e.url)}" rel="noopener">link</a>` : ''}`,
    publications: e => `<cite>${esc(e.full)}</cite>${e.note ? ` — ${rich(e.note)}` : ''}${e.url ? ` <a href="${esc(e.url)}" rel="noopener">link</a>` : ''}`,
    quotes: e => `<blockquote>${rich(e.text)}</blockquote><span class="src" title="${esc((e.source_full || '').replace(/\*/g, ''))}">${rich(e.source_short || '')}</span>`,
  };
  function around(t, focus) {
    // Letters, publications and quotes in the calendar year of t.
    const y0 = Math.floor(t), y1 = y0 + 1;
    let h = '';
    const types = D.editing ? ['events', 'letters', 'publications', 'quotes'] : []; // Present: each is a step of its own
    for (const type of types) {
      if (type === 'quotes' && !quotesOn) continue;
      const hits = D.tracks[type].filter(e => e.a < y1 && e.b > y0);
      if (!hits.length) continue;
      h += `<h3>${TRACKS[type]} in ${y0}</h3><ul class="t-${type}">` + hits.map(e =>
        `<li class="${focus === type + e.id ? 'focus' : ''}"><span class="d">${esc(e.when)}</span> ${ITEM[type](e)}${edit(type, e.id)}</li>`).join('') + '</ul>';
    }
    if (D.createUrls) h += `<p class="adds">Add in ${y0}: ` + [['events', 'event'], ['letters', 'letter'], ['publications', 'publication'], ['quotes', 'secondary lit'], ['locations', 'location']]
      .map(([type, label]) => `<a href="${D.createUrls[type].replace('year=9999', 'year=' + y0)}">${label}</a>`).join(' · ') + '</p>';
    if (!D.editing) { // Present: the year's quotes in a corner of the map, not in a side column
      $('qbox').innerHTML = h; $('qbox').hidden = !h;
      return;
    }
    $('around').innerHTML = h;
    $('around').querySelector('.focus')?.scrollIntoView({ block: 'nearest' });
  }

  // ---------- stepping: places, letters and publications in date order ----------
  const stops = (() => { const seen = new Set();
    return [...L_].sort((x, y) => x.a - y.a).filter(s => { const k = `${s.visit}:${s.a}:${s.b}`; return seen.has(k) ? false : seen.add(k); }); })();
  const stopOf = s => stops.findIndex(x => x.a === s.a && x.b === s.b && x.visit === s.visit);
  const ORDER = { place: 0, events: 1, letters: 2, publications: 3, quotes: 4 };
  const steps = [
    ...stops.map(s => ({ kind: 'place', a: s.a, s, key: 'locations' + s.id })),
    ...D.tracks.events.filter(inShow).map(e => ({ kind: 'events', a: e.a, e, key: 'events' + e.id })),
    ...D.tracks.letters.filter(e => inShow(e) && !(e.publicationId && D.tracks.publications.some(p => p.id === e.publicationId && inShow(p)))).map(e => ({ kind: 'letters', a: e.a, e, key: 'letters' + e.id })),
    ...D.tracks.publications.filter(inShow).map(e => ({ kind: 'publications', a: e.a, e, key: 'publications' + e.id })),
    ...(quotesOn ? D.tracks.quotes.filter(inShow) : []).map(e => ({ kind: 'quotes', a: e.a, e, key: 'quotes' + e.id })),
  ].sort((x, y) => x.a - y.a || ORDER[x.kind] - ORDER[y.kind] || (x.e?.id ?? 0) - (y.e?.id ?? 0));
  let si = -1; // the current step

  function go(j) {
    if (j < 0 || j >= steps.length) return;
    const fwd = si + 1;
    si = j;
    const st = steps[j];
    if (st.kind === 'place') { closeOverlay(); setT(st.a + EPS, 'frame'); }
    else { setT(st.a + EPS, 'frame', st.key); openOverlay(st, { closed: !D.editing && st.kind === 'publications' && j === fwd }); }
    showPos();
  }
  // After the slider or a click on the map: the current step is the last one at or before the date.
  function syncStep() {
    si = steps.reduce((k, st, j) => (st.a <= t + 1e-9 ? j : k), -1);
    closeOverlay(); showPos();
  }
  function showPos() {
    $('pos').textContent = steps.length ? `${si + 1} of ${steps.length}` : '';
    $('prev').disabled = si <= 0;
    $('next').disabled = si >= steps.length - 1;
  }
  // A closed book opens on the next click before the presentation moves on.
  function next() { const b = document.querySelector('#overlay:not([hidden]) .book.closed'); b ? openCover(b) : go(si + 1); }
  $('prev').onclick = () => go(si - 1); $('next').onclick = next;
  document.addEventListener('keydown', e => {
    if (e.target.closest('input:not([type=range]):not([type=checkbox]),textarea,select') || e.metaKey || e.ctrlKey) return;
    // ← → and a presentation clicker's PageDown / PageUp step; F toggles fullscreen.
    const NEXT = ['ArrowRight', 'PageDown'], PREV = ['ArrowLeft', 'PageUp'];
    if (NEXT.includes(e.key) || PREV.includes(e.key)) { e.preventDefault(); NEXT.includes(e.key) ? next() : go(si - 1); }
    if (e.key === 'f' || e.key === 'F') toggleFullscreen();
    if (e.key === 'Escape') closeOverlay();
  });
  // While dragging, just keep the place in view; when you let go, zoom to where he is.
  $('slider').addEventListener('input', e => { setT(+e.target.value, 'follow'); closeOverlay(); });
  $('slider').addEventListener('change', e => { setT(+e.target.value, 'frame'); syncStep(); });
  $('all').onclick = () => allBounds && (reduce ? map.fitBounds(allBounds) : map.flyToBounds(allBounds, { duration: 0.7 }));

  // ---------- fullscreen: just the map and the step controls ----------
  function toggleFullscreen() {
    if (document.fullscreenElement) document.exitFullscreen();
    else document.documentElement.requestFullscreen?.().catch(() => document.body.classList.toggle('fs'));
  }
  $('fs').onclick = toggleFullscreen;
  document.addEventListener('fullscreenchange', () => {
    document.body.classList.toggle('fs', !!document.fullscreenElement);
    setTimeout(() => map.invalidateSize(), 100);
  });

  // ---------- overlay: a letter or publication on top of the map ----------
  function openOverlay(st, opts = {}) {
    if (st.kind === 'publications') return openBook(st, opts.closed);
    if (st.kind === 'letters') return openLetter(st);
    if (st.kind === 'quotes') return openLit(st);
    const e = st.e, o = $('overlay');
    const pub = st.kind === 'publications', ev = st.kind === 'events';
    const kind = pub ? 'Publication' : ev ? 'Life event' : (e.title.startsWith('From ') ? 'Letter received' : 'Letter');
    const title = pub
      ? `<cite>${esc(e.full)}</cite>${e.translated ? ` <span class="tr">[${esc(e.translated)}]</span>` : ''}`
      : esc(e.title);
    const imgs = e.images || [];
    const notes = D.editing ? (pub || ev ? e.note : e.summary) : ''; // your notes stay out of Present mode
    o.innerHTML = `<div class="ov-panel t-${st.kind}" role="dialog" aria-modal="false"><button class="ov-close" aria-label="Close">×</button>
      <div class="ov-kind">${kind} · ${esc(e.when)}${ev ? esc(age(e.a, e.b - EPS)) : ''}</div>
      <h2>${title}</h2>
      ${e.caption ? `<p class="ov-cap">${rich(e.caption)}</p>` : ''}
      ${imgs.length ? `<figure class="ov-main"><img src="${esc(imgs[0].url)}" alt=""><figcaption>${esc(imgs[0].caption || '')}</figcaption></figure>` : ''}
      ${imgs.length > 1 ? `<div class="ov-thumbs">${imgs.map((im, i) => `<button data-i="${i}" class="${i ? '' : 'on'}"><img src="${esc(im.url)}" alt="${esc(im.caption || '')}"></button>`).join('')}</div>` : ''}
      ${(e.extracts || []).length ? `<div class="ov-extracts">${e.extracts.map(x => `<blockquote><p class="orig">${rich(x.text)}</p>${x.translation ? `<p class="trans">${rich(x.translation)}</p>` : ''}${x.locator ? `<span class="loc">${esc(x.locator)}</span>` : ''}</blockquote>`).join('')}</div>` : ''}
      ${e.body ? `<div class="ov-letter">${paras(e.body)}</div>` : ''}
      ${e.bodyTranslation ? `<div class="ov-letter ov-trans">${paras(e.bodyTranslation)}</div>` : ''}
      ${notes ? `<p class="ov-note">${rich(notes)}</p>` : ''}
      ${e.reference && (!ev || D.editing) ? `<p class="src">${rich(e.reference)}</p>` : ''}
      ${D.editing ? `<p class="ov-edit"><a href="${editHref(st.kind, e.id)}">edit</a></p>` : ''}</div>`;
    o.querySelector('.ov-close').onclick = closeOverlay;
    // the big picture opens full screen, starting at whichever one is showing
    const main = o.querySelector('.ov-main img');
    if (main) main.onclick = () => window.Lightbox?.open(imgs, Math.max(0, imgs.findIndex(im => im.url === main.getAttribute('src'))));
    o.querySelectorAll('.ov-thumbs button').forEach(b => b.onclick = () => {
      const im = imgs[+b.dataset.i];
      o.querySelector('.ov-main img').src = im.url;
      o.querySelector('.ov-main figcaption').textContent = im.caption || '';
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
    const sent = l.direction !== 'received';
    const here = locate(l.a), hisPlace = here?.kind === 'at' ? here.s.place : here?.kind === 'travel' ? here.from.place : '';
    const from = l.sentFrom || (sent ? hisPlace : l.place);
    const to = sent ? l.correspondent : (D.name || '');
    const signed = sent ? (D.name || '') : l.correspondent;
    const imgs = l.images || [];
    return `<p class="sh-date">${from ? esc(from) + ', ' : ''}${esc(l.when)}</p>
      <p class="sh-addr"><span class="to">To</span><span class="name">${esc(to)}</span>${sent && l.place ? `<span class="where">${esc(l.place)}</span>` : ''}</p>
      ${l.caption ? `<p class="sh-cap">${rich(l.caption)}</p>` : ''}
      ${l.body ? `<p class="sh-body${hl(l.body)}">${rich(l.body.trim())}</p>` : ''}
      ${signed ? `<p class="sh-sign">[${esc(signed)}]</p>` : ''}
      ${l.bodyTranslation ? `<p class="sh-body sh-trans${hl(l.bodyTranslation)}">${rich(l.bodyTranslation.trim())}</p>` : ''}
      ${imgs.length ? `<div class="sh-thumbs">${imgs.map((im, i) => `<button data-i="${i}" title="${esc(im.caption || '')}"><img src="${esc(im.url)}" alt="${esc(im.caption || '')}"></button>`).join('')}</div>` : ''}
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
  }
  // ---------- secondary literature: the passage, large, with its citation as a footnote ----------
  function openLit(st) {
    const e = st.e, o = $('overlay');
    o.innerHTML = `<article class="lit" role="dialog" aria-modal="false" aria-label="Secondary literature"><button class="ov-close" aria-label="Close">×</button>
      <p class="lit-kind">Secondary literature · ${esc(e.when)}</p>
      <blockquote class="lit-q">${rich(e.text)}</blockquote>
      ${e.source_short ? `<p class="lit-cite">${rich(e.source_short)}</p>` : ''}
      ${e.source_full ? `<p class="lit-full">${rich(e.source_full)}</p>` : ''}
      ${D.editing && e.note ? `<p class="ov-note">${rich(e.note)}</p>` : ''}
      ${D.editing ? `<p class="ov-edit"><a href="${editHref('quotes', e.id)}">edit</a></p>` : ''}</article>`;
    o.querySelector('.ov-close').onclick = closeOverlay;
    o.onclick = ev2 => { if (ev2.target === o) closeOverlay(); };
    o.hidden = false;
  }
  const letterById = id => D.tracks.letters.find(l => l.id === id);

  // A publication opens like a book: the title page on the left (pictures), the text on the right.
  // Text with blank lines between paragraphs; single line breaks kept (a letter's salutation, its close).
  const paras = text => text.trim().split(/\n\s*\n/).map(p => `<p>${rich(p).replace(/\n/g, '<br>')}</p>`).join('');
  function openBook(st, closed) {
    const e = st.e, o = $('overlay'), imgs = e.images || [], xs = e.extracts || [];
    const inside = (e.letters || []).map(letterById).filter(Boolean); // letters about this book open inside it
    const here = locate(e.a), place = here?.kind === 'at' ? here.s.place : here?.kind === 'travel' ? here.from.place : '';
    const thumbs = imgs.length > 1 ? `<div class="bk-thumbs" aria-label="Pictures">${imgs.map((im, i) =>
      `<button class="bk-thumb${i ? '' : ' on'}${im.titlePage ? ' tp' : ''}" data-i="${i}" title="${esc(im.titlePage ? 'Title page' : im.caption || '')}"><img src="${esc(im.url)}" alt="${esc(im.caption || '')}"></button>`).join('')}</div>` : '';
    o.innerHTML = `<article class="book${closed ? ' closed' : ''}${imgs.length ? '' : ' single'}" role="dialog" aria-modal="false" aria-label="${esc(e.title)}">
      <button class="bk-close ov-close" aria-label="Close">×</button>
      <div class="bk-cover" role="button" tabindex="0" aria-label="Open"><div class="ct">${esc(e.title)}</div><div class="ca">${esc(D.name || '')}</div><div class="cy">${esc(e.when)}</div></div>
      ${imgs.length ? `<section class="bk-page bk-left"><figure class="bk-plate"><div class="frame"><img alt=""></div><figcaption></figcaption></figure>${thumbs}</section>` : ''}
      <section class="bk-page bk-right">
        <h1><cite>${esc(e.full)}</cite></h1>
        ${e.translated ? `<p class="bk-tr">${esc(e.translated)}</p>` : ''}
        <p class="bk-byline">${esc(D.name || '')} <span>· ${place ? esc(place) + ', ' : ''}${esc(e.when)}</span></p>
        ${e.caption ? `<p class="bk-note">${rich(e.caption)}</p>` : ''}
        ${D.editing && e.note ? `<p class="bk-private">${rich(e.note)}</p>` : ''}
        ${xs.length ? `<div class="bk-extracts"><h2>Extracts</h2>${xs.map(x => `<blockquote class="bk-extract">${x.locator ? `<span class="loc">${esc(x.locator)}</span>` : ''}<p class="orig">${rich(x.text)}</p>${x.translation ? `<p class="trans">${rich(x.translation)}</p>` : ''}</blockquote>`).join('')}</div>` : ''}
        ${inside.length ? `<div class="bk-letters"><h2>${inside.length > 1 ? 'Letters' : 'A letter'}</h2>${inside.map(l =>
          `<details class="bk-letter"><summary><span class="who">${esc(l.title)}${l.place ? `, ${esc(l.place)}` : ''}</span> <span class="when">${esc(l.when)}</span>${l.caption ? `<span class="cap">${rich(l.caption)}</span>` : ''}</summary>
           <div class="sheet in-book" data-letter="${l.id}">${letterSheet(l, true)}</div></details>`).join('')}</div>` : ''}
        ${D.editing && e.reference ? `<p class="src">${rich(e.reference)}</p>` : ''}
        ${D.editing ? `<p class="ov-edit">${e.url ? `<a href="${esc(e.url)}" rel="noopener">link</a> · ` : ''}<a href="${editHref(st.kind, e.id)}">edit</a></p>` : ''}
      </section></article>`;
    const book = o.querySelector('.book'), cover = book.querySelector('.bk-cover');
    o.querySelector('.bk-close').onclick = closeOverlay;
    cover.onclick = () => openCover(book);
    cover.onkeydown = ev2 => { if (ev2.key === 'Enter' || ev2.key === ' ') { ev2.preventDefault(); ev2.stopPropagation(); openCover(book); } };
    // The title page (always first) is the page the book opens at; the others are numbered figures.
    const figs = imgs.filter(im => !im.titlePage).length;
    const label = (im, i) => im.titlePage ? '<span class="n">Title page</span>'
      : figs > 1 ? `<span class="n">Fig. ${i + 1 - (imgs[0].titlePage ? 1 : 0)}</span>` : '';
    let at = 0;
    const show = i => {
      at = i; const im = imgs[i];
      book.querySelector('.bk-plate').classList.toggle('tp', !!im.titlePage);
      book.querySelector('.bk-plate img').src = im.url;
      book.querySelector('.bk-plate img').alt = im.caption || (im.titlePage ? 'Title page' : '');
      const cap = im.titlePage && /^title[ -]?page$/i.test((im.caption || '').trim()) ? '' : esc(im.caption || '');
      book.querySelector('.bk-plate figcaption').innerHTML = label(im, i) + cap;
      book.querySelectorAll('.bk-thumb').forEach(b => b.classList.toggle('on', +b.dataset.i === i));
    };
    if (imgs.length) {
      show(0);
      book.querySelector('.bk-plate img').onclick = () => window.Lightbox?.open(imgs, at); // full screen, from the one showing
      book.querySelectorAll('.bk-thumb').forEach(b => b.onclick = () => show(+b.dataset.i));
    }
    book.querySelectorAll('[data-letter]').forEach(el => wireThumbs(el, letterById(+el.dataset.letter)?.images || []));
    o.onclick = ev2 => { if (ev2.target === o) closeOverlay(); };
    o.hidden = false;
    if (closed) cover.focus({ preventScroll: true });
  }
  function openCover(book) { book.classList.remove('closed'); }
  function closeOverlay() { $('overlay').hidden = true; }

  // ---------- render ----------
  function setT(x, mode, focus) {
    t = Math.min(Math.max(x, D.t0), D.t1 - EPS);
    $('slider').value = t;
    const loc = locate(t);
    let active = new Set();
    if (!loc) {
      $('when').textContent = yr(t) + age(t, t); $('where').textContent = ''; $('status').innerHTML = '';
      $('modern').textContent = $('note').textContent = $('source').textContent = '';
      route.setLatLngs([]);
    } else if (loc.kind === 'travel') {
      $('when').textContent = (yr(loc.from.b - EPS) === yr(loc.to.a) ? yr(loc.to.a) : `${yr(loc.from.b - EPS)}–${yr(loc.to.a)}`) + age(loc.from.b - EPS, loc.to.a);
      $('where').textContent = `${loc.from.place} → ${loc.to.place}`;
      $('status').innerHTML = D.editing ? '<span class="pill">Between stays</span>' : '';
      $('modern').textContent = ''; $('source').textContent = '';
      $('note').textContent = D.editing ? `Left ${loc.from.place} (${loc.from.when}); next known at ${loc.to.place} (${loc.to.when}).` : '';
      route.setLatLngs([[loc.from.lat, loc.from.lon], [loc.to.lat, loc.to.lon]]);
    } else {
      const g = loc.group, s = loc.s;
      $('when').textContent = s.when + age(s.a, s.b - EPS);
      $('where').textContent = g.map(x => x.place).join(', ');
      const srcs = [...new Set(g.map(x => (x.source || '').trim()).filter(Boolean))];
      if (!D.editing) { // Present: just the date and the place
        $('status').innerHTML = $('modern').textContent = $('note').textContent = $('source').textContent = '';
      } else {
      $('status').innerHTML = (srcs.length ? '' : '<span class="pill prov">Provisional</span>')
        + (s.visit ? '<span class="pill">Visit</span>' : '')
        + (loc.kind === 'before' ? '<span class="pill">Not here yet</span>' : loc.kind === 'after' ? '<span class="pill">Last known place</span>' : '');
      const mods = [...new Set(g.map(x => x.modern).filter(Boolean))];
      $('modern').textContent = mods.length ? 'Today: ' + mods.join('; ') : '';
      // One place: its note. Several (same dates): each note led by its place.
      $('note').innerHTML = g.length === 1 ? rich(s.note || '')
        : g.filter(x => x.note).map(x => `<span class="sc">${esc(x.place)}.</span> ${rich(x.note)}`).join('<br>');
      $('source').innerHTML = (srcs.length ? 'Source: ' + rich(srcs.join('; ')) : '') + editLine(g);
      }
      if (loc.kind === 'at') active = new Set(g.map(x => 'locations' + x.id));
      route.setLatLngs([]);
    }
    if (loc) {
      if (mode === 'frame') frame(loc);
      else if (mode === 'follow' && !map.getBounds().pad(-0.1).contains([loc.lat, loc.lon])) map.panTo([loc.lat, loc.lon]);
    }
    // Only the place he is in is named (both ends while travelling): other names would clutter the map.
    const named = new Set(!loc ? [] : loc.kind === 'travel' ? [loc.from.id, loc.to.id] : loc.group.map(x => x.id));
    // Where he came from, in a lighter red: the previous home (a visit counts from the home it left),
    // or, between stays, the place he is leaving.
    const cameFrom = !loc ? null : loc.kind === 'travel' ? loc.from
      : loc.kind === 'at' ? stops.filter(x => !x.visit && x.a < loc.s.a).pop() : null;
    const prev = new Set(cameFrom ? L_.filter(x => x.a === cameFrom.a && x.b === cameFrom.b && x.visit === cameFrom.visit).map(x => x.id) : []);
    if (loc?.kind === 'travel') active = new Set(['locations' + loc.to.id]);
    L_.forEach((s, i) => {
      dots[i].getElement()?.classList.toggle('on', active.has('locations' + s.id));
      dots[i].getElement()?.classList.toggle('prev', prev.has(s.id) && !active.has('locations' + s.id));
      dots[i].getTooltip()?.getElement()?.classList.toggle('ahead', !named.has(s.id));
    });
    const y0 = Math.floor(t);
    for (const b of $('tracks').querySelectorAll('button[data-k]')) {
      const e = byKey[b.dataset.k];
      b.classList.toggle('on', b.dataset.k.startsWith('locations') ? active.has(b.dataset.k) : e.a < y0 + 1 && e.b > y0);
    }
    $('tracks').style.setProperty('--now', pc(t));
    around(t, focus);
    if (!D.editing) {
      const caps = loc && loc.kind !== 'travel' ? [...new Set(loc.group.map(x => x.caption).filter(Boolean))] : [];
      $('caption').innerHTML = `<b>${esc($('where').textContent)}</b> <span>${esc($('when').textContent)}</span>`
        + (caps.length ? `<div class="cap">${caps.map(rich).join(' · ')}</div>` : '');
    }
    if (!D.slides) history.replaceState(null, '', '#' + t.toFixed(3));
  }

  // ---------- slides: every Present step as a 16:9 page, for saving as a PDF ----------
  // Each step is shown on the live map, then copied (map, caption and card) into a page of its own.
  // A book is two slides, closed then open, and one more for each letter inside it.
  // Secondary lit is left out: it goes to the reading script, under the slide it follows.
  const insideOf = e => (e.letters || []).map(letterById).filter(Boolean);
  const titleOf = st => st.kind === 'place' ? st.s.place : st.e.title;
  function numbering() { // [step, first slide, last slide] for every step
    let n = 0;
    return steps.map(st => { const first = n + 1; n += st.kind === 'publications' ? 2 + insideOf(st.e).length : 1; return [st, first, n]; });
  }
  const frames = () => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)));
  async function settle() {
    await frames();
    const t0 = performance.now();
    while (performance.now() - t0 < 8000 && document.querySelector('#tl img.leaflet-tile:not(.leaflet-tile-loaded)'))
      await new Promise(r => setTimeout(r, 60));
    await Promise.all([...$('overlay').querySelectorAll('img')].map(i => i.decode().catch(() => {})));
    await frames();
  }
  // A long letter or book page scrolls in Present; on paper it can't, so it is made smaller until it fits.
  function fit() {
    const boxes = [...$('overlay').querySelectorAll('.sheet, .lit, .ov-panel, .bk-right')].filter(b => b.offsetParent);
    for (const box of boxes) {
      const kids = [...box.children];
      for (let z = 1; box.scrollHeight > box.clientHeight + 1 && z > 0.42; ) {
        z = Math.round((z - 0.04) * 100) / 100;
        kids.forEach(k => { k.style.zoom = z; });
      }
    }
  }
  async function buildSlides() {
    const out = $('slides'), status = $('slides-status');
    const nums = numbering(), total = nums.length ? nums[nums.length - 1][2] : 0;
    await Promise.all([geoReady, document.fonts?.ready]);
    map.invalidateSize();
    let n = 0;
    const snap = () => {
      n++;
      const page = document.createElement('section');
      page.className = 'slide';
      page.append($('mapbox').cloneNode(true));
      page.insertAdjacentHTML('beforeend', `<span class="slide-n">${n}</span>`);
      out.append(page);
      status.textContent = `Making slide ${n} of ${total}…`;
    };
    for (let j = 0; j < steps.length; j++) {
      const st = steps[j];
      go(j); await settle(); fit(); snap();
      if (st.kind !== 'publications') continue;
      const book = $('overlay').querySelector('.book');
      openCover(book); await settle(); fit(); snap();
      for (const d of book.querySelectorAll('.bk-letter')) { // each letter inside the book, on its own
        book.classList.add('only-letter');
        book.querySelectorAll('.bk-letter').forEach(x => { x.open = x === d; });
        await settle(); fit(); snap();
      }
    }
    closeOverlay();
    document.body.classList.add('slides-done');
    status.textContent = `${n} slides. Save as PDF with ⌘P / Ctrl+P.`;
  }
  // The reading script: each passage of secondary lit under the slide it comes after.
  function buildScript() {
    const nums = numbering();
    const qs = D.tracks.quotes.filter(inShow).sort((x, y) => x.a - y.a || x.id - y.id);
    const groups = new Map();
    for (const q of qs) {
      const at = nums.filter(([st]) => st.a <= q.a).pop(); // same date: after the place, event, letter or book
      const k = at ? at[2] : 0;
      if (!groups.has(k)) groups.set(k, { at, qs: [] });
      groups.get(k).qs.push(q);
    }
    $('slides').innerHTML = `<article class="script"><h1>${esc(D.name || '')}: reading script</h1>
      <p class="muted">Secondary literature, to read out. Each passage comes after the slide named above it.</p>
      ${qs.length ? '' : '<p>No secondary lit on this timeline.</p>'}
      ${[...groups.values()].map(({ at, qs }) => `<section><h2>${at ? `After slide ${at[2]} <span>${esc(titleOf(at[0]))} · ${esc(at[0].kind === 'place' ? at[0].s.when : at[0].e.when)}</span>` : 'Before slide 1'}</h2>
        ${qs.map(q => `<div class="sc-q"><p class="sc-when">${esc(q.when)}</p><blockquote>${rich(q.text)}</blockquote>
          ${q.source_short ? `<p class="lit-cite">${rich(q.source_short)}</p>` : ''}${q.note ? `<p class="sc-note">${rich(q.note)}</p>` : ''}</div>`).join('')}</section>`).join('')}
    </article>`;
    document.body.classList.add('slides-done');
    $('slides-status').textContent = `${qs.length} passage${qs.length === 1 ? '' : 's'}. Save as PDF with ⌘P / Ctrl+P.`;
  }

  if (D.slides === 'script') buildScript();
  else if (D.slides) buildSlides();
  else {
    // Start at the date in the URL (#1613.5), else the first step.
    const fromHash = parseFloat(location.hash.slice(1));
    if (Number.isFinite(fromHash)) { setT(fromHash); syncStep(); }
    else if (steps.length) go(0);
    else setT(D.t0);
  }
})();
