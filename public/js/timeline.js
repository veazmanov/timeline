// The map timeline. Data comes from the page as decimal years:
// every entry has a (start) and b (end of the period its date names).
// Two modes. Present (D.editing false) steps through places, life events, letters, books and, if switched on for
// this window, secondary lit; each opens over the map. Edit (D.editing true) adds notes, sources, and edit and add links.
(() => {
  const el = document.getElementById('tl-data');
  if (!el) return;
  const D = JSON.parse(el.textContent), $ = id => document.getElementById(id);
  const TRACKS = { locations: 'Places', events: 'Life events', letters: 'Letters', publications: 'Publications', quotes: 'Secondary lit' };
  const L_ = D.tracks.locations, EPS = 1e-6;
  const STAYS = L_.filter(s => !s.elsewhere); // where the person was; the others are places in the story they weren't at
  const inShow = e => e.present !== false; // the entry's "in the presentation" tick box
  if (!D.editing) for (const type of ['events', 'letters', 'publications', 'quotes']) D.tracks[type] = D.tracks[type].filter(inShow);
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
  const map = L.map('map', { zoomSnap: 0.25, maxZoom: 12 });
  if (D.basemap === 'natural') naturalEarth(map);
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
      layer.load = () => layer.loaded ||= fetch(`${D.geoBase}/${file}.json?v=${D.geoVersion}`).then(r => r.json()).then(j => (layer.addData(j), j));
      return layer;
    };
    const land = geo('land', { className: 'ne-land', stroke: false, fillOpacity: 1 }, pane('ne-land', 201));
    const lakes = geo('lakes', { className: 'ne-water', stroke: false, fillOpacity: 1 }, pane('ne-lakes', 203));
    const rivers = geo('rivers', f => ({ className: 'ne-river', weight: f.properties.scalerank <= 4 ? 1.4 : f.properties.scalerank <= 7 ? 1 : 0.6 }), pane('ne-rivers', 204));
    const borders = geo('borders', { className: 'ne-border', weight: 0.8, dashArray: '3 3' }, pane('ne-borders', 205));
    for (const l of [land, lakes, rivers]) l.load().then(() => l.addTo(map));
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
    // Borders c. 1600 (bin/build-borders-1600, from Historical Basemaps): the Empire drawn firmly, the Ottoman
    // Empire a little less so, the others lightly, each with its name. On from the start; the switch is in the layers menu.
    const p1600 = pane('ne-1600', 206);
    const states = L.layerGroup();
    const shapes1600 = geo('borders1600', f => f.properties.hre
      ? { className: 'ne-hre', weight: 2, fillOpacity: 1 } : f.properties.ottoman
      ? { className: 'ne-ottoman', weight: 1.8, fillOpacity: 1 } : { className: 'ne-1600', weight: 0.9, fill: false }, p1600);
    const borders1600 = L.layerGroup([shapes1600, states]).on('add', () => {
      map.attributionControl.addAttribution(HB);
      shapes1600.load().then(j => { if (!states.getLayers().length) for (const f of j.features) states.addLayer(
        L.marker(f.properties.at, { pane: p1600, interactive: false, keyboard: false,
          icon: L.divIcon({ className: 'ne-state' + (f.properties.hre ? ' hre' : f.properties.ottoman ? ' ottoman' : ''), html: esc(f.properties.name), iconSize: null }) })); });
    }).on('remove', () => map.attributionControl.removeAttribution(HB));
    const HB = 'Borders c. 1600: <a href="https://github.com/aourednik/historical-basemaps">Historical Basemaps</a>';
    borders1600.addTo(map);
    const names = L.layerGroup(); // a stand-in: switching it toggles the place labels
    names.on('add', () => map.getContainer().classList.remove('hidenames')).on('remove', () => map.getContainer().classList.add('hidenames'));
    names.addTo(map);
    L.control.layers(null, { 'Place names': names, ...(D.reliefVersion ? { 'Relief': relief } : {}), 'Rivers': rivers, 'Lakes': lakes, 'Borders c. 1600': borders1600, 'Modern borders': borders }, { position: 'topright' }).addTo(map);
  }
  const SIDES = { right: [7, 0], left: [-7, 0], top: [0, -7], bottom: [0, 7] };
  const dots = L_.map(s => L.circleMarker([s.lat, s.lon], { radius: s.visit ? 5 : 6, className: 'stg' + (s.elsewhere ? ' away' : s.visit ? ' v' : '') })
    .bindTooltip(esc(s.place), { permanent: true, direction: SIDES[s.label] ? s.label : 'right', offset: SIDES[s.label] || SIDES.right, className: 'lbl' })
    .on('click', () => toPlace(s)).addTo(map));
  const awayLine = L.polyline([], { className: 'away-way', interactive: false }).addTo(map); // from where the person is to a place elsewhere
  const route = L.polyline([], { className: 'route', interactive: false }).addTo(map);
  const letterLine = L.layerGroup().addTo(map); // a letter's way: from where it was written to where it went
  if (L_.length) {
    map.fitBounds(L.latLngBounds(L_.map(s => [s.lat, s.lon])).pad(0.15)); // start with the whole life
  } else map.setView([49, 11], 4);
  // Zoom to a step: the place (or group of places) plus the previous home, so you see where he came from.
  // Between stays: both ends of the journey. Never closer than zoom 8, so there is always some context.
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const allBounds = L_.length ? L.latLngBounds(L_.map(s => [s.lat, s.lon])).pad(0.15) : null;
  function frame(loc) {
    if (!loc && !away) return;
    let pts;
    if (away) pts = [away, ...(placed(loc) ? [loc] : [])];
    else if (loc.kind === 'travel') pts = [loc.from, loc.to];
    else {
      // the last home base before this one (a visit counts from the home it left)
      const from = loc.kind === 'at' ? stops.filter(x => !x.visit && x.a < loc.s.a).pop() : null;
      pts = [...loc.group, ...(from ? [from] : [])];
    }
    // "How much of the map to show" on the place's form: each step wider doubles it.
    const out = Math.max(0, ...(away ? [away] : loc.group || []).map(s => s.zoomOut || 0));
    const b = L.latLngBounds(pts.map(p => [p.lat, p.lon])).pad((2 ** out - 1) / 2);
    const opts = { padding: [70, 70], maxZoom: 8 - out };
    reduce ? map.fitBounds(b, { ...opts, animate: false }) : map.flyToBounds(b, { ...opts, duration: 0.7 });
  }
  const labels = () => $('map').classList.toggle('nolabels', map.getZoom() < 5.5);
  map.on('zoomend', labels); labels();

  // ---------- tracks ----------
  const span = D.t1 - D.t0, pc = x => ((x - D.t0) / span * 100).toFixed(3) + '%';
  const progress = $('time-progress'), progressFill = progress.querySelector('span');
  const byKey = {};
  $('tracks').innerHTML = Object.entries(TRACKS).map(([type, name]) => {
    const items = D.tracks[type];
    const marks = items.map(e => {
      byKey[type + e.id] = e;
      const w = Math.max(0, (Math.min(e.b, D.t1) - Math.max(e.a, D.t0)) / span * 100);
      return `<button class="m ${type === 'locations' && e.elsewhere ? 'away' : type === 'locations' && e.visit ? 'v' : ''} ${inShow(e) ? '' : 'out'}" data-k="${type}${e.id}" title="${esc(e.when + ': ' + e.title)}"
        style="left:${pc(Math.max(e.a, D.t0))};width:max(${type === 'locations' ? 4 : 3}px,${w.toFixed(3)}%)"></button>`;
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


  // ---------- secondary lit: on or off per window, in Edit and Present alike ----------
  // Settings gives the default. The switch in the bar changes this window only (kept for the tab, and separately for
  // Edit and Present), so you can run one window with the secondary lit for yourself and one without for the audience.
  const LIT_KEY = 'timeline-lit-' + location.pathname;
  let litChoice = null;
  try { litChoice = sessionStorage.getItem(LIT_KEY); } catch (e) {}
  const quotesOn = litChoice === null ? D.presentQuotes : litChoice === '1';
  const qs = $('quotes-on');
  if (qs) {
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
  const ORDER = { place: 0, events: 1, letters: 2, publications: 3, quotes: 4 };
  const steps = [
    ...stops.map(s => ({ kind: 'place', a: s.a, s, key: 'locations' + s.id })),
    ...L_.filter(s => s.elsewhere).map(s => ({ kind: 'place', a: s.sa ?? s.a, s, key: 'locations' + s.id })),
    ...D.tracks.events.filter(inShow).map(e => ({ kind: 'events', a: e.sa ?? e.a, e, key: 'events' + e.id })),
    ...D.tracks.letters.filter(e => inShow(e) && !(e.publicationId && D.tracks.publications.some(p => p.id === e.publicationId && inShow(p)))).map(e => ({ kind: 'letters', a: e.sa ?? e.a, e, key: 'letters' + e.id })),
    ...D.tracks.publications.filter(inShow).map(e => ({ kind: 'publications', a: e.sa ?? e.a, e, key: 'publications' + e.id })),
    // Edit, switched on: every passage is a step, so one left out can be switched back in from the map.
    ...(quotesOn ? D.tracks.quotes.filter(e => D.editing || inShow(e)) : []).map(e => ({ kind: 'quotes', a: e.sa ?? e.a, e, key: 'quotes' + e.id })),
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
    closeOverlay(); setT(D.t0); // the tracks wait at the start; nowhere in particular is marked on the map
    dots.forEach(d => { d.getElement()?.classList.remove('on', 'prev'); d.getTooltip()?.getElement()?.classList.add('ahead'); });
    route.setLatLngs([]); placeCard(null);
    $('caption').innerHTML = Cards.placeCaption('The Holy Roman Empire', 'c. 1600', '');
    history.replaceState(null, '', '#empire'); // so a reload opens here again
    frameEmpire(animate);
  }
  map.on('resize', () => onEmpire() && frameEmpire(false)); // all of it still, after going fullscreen or folding the bar

  function go(j) {
    if (j < 0 || j >= steps.length) return;
    const fwd = si + 1, back = j === si - 1;
    si = j;
    const st = steps[j], opening = fwd === 0;
    away = st.s?.elsewhere ? st.s : null;
    placeAt = st.kind === 'place' && back ? thingsAt(sceneOf(st.s, st.a + EPS)).things.length : 0; // back into a place: its last thing
    $('map').classList.toggle('empire', onEmpire());
    if (onEmpire()) showEmpire(!opening);
    else if (st.kind === 'place') { closeOverlay(); setT(st.a + EPS, 'frame'); }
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
    placeAt = 0; showPlace(locate(t));
    closeOverlay(); showPos(); quickEditLink();
  }
  function showPos() {
    $('pos').textContent = steps.length ? `${si + 1} of ${steps.length}` : '';
    $('prev').disabled = si <= 0;
    $('next').disabled = si >= steps.length - 1;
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
      return { key: `${si}:${placeAt}`, imgs: placeAt ? things[placeAt - 1].imgs : own };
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
    if (b?.classList.contains('closed')) return openCover(b);
    if (b && +b.dataset.page < +b.dataset.pages) return b.turn(+b.dataset.page + 1);
    if (atPlace() && placeAt < thingsAt(scene()).things.length) { placeAt++; showPlace(scene()); return showPos(); }
    go(si + 1);
  }
  function prev() {
    if (stepPictures(-1)) return;
    const b = openBookOnScreen();
    if (b && !b.classList.contains('closed') && +b.dataset.page > 0) return b.turn(+b.dataset.page - 1);
    if (atPlace() && placeAt > 0) { placeAt--; showPlace(scene()); return showPos(); }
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
  // While dragging, just keep the place in view; when you let go, zoom to where he is.
  $('all').onclick = () => allBounds && (reduce ? map.fitBounds(allBounds) : map.flyToBounds(allBounds, { duration: 0.7 }));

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

  // ---------- what opens over the map: a book, a letter, secondary lit, or (below) a life event ----------
  function openOverlay(st, opts = {}) {
    letterLine.clearLayers(); $('overlay').classList.remove('with-way');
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
    const o = $('overlay'), wide = $('mapbox').clientWidth > 900;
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
      const w = $('mapbox').clientWidth, sheet = o.querySelector('.sheet')?.offsetWidth || w / 2;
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
  function closeOverlay() { $('overlay').hidden = true; $('overlay').classList.remove('with-way'); letterLine.clearLayers(); }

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
    placeAt = Math.min(placeAt, things.length);
    placeCard(placeAt ? things[placeAt - 1] : own.length ? { imgs: own } : null);
    return things.length;
  }

  // ---------- render ----------
  function setT(x, mode) {
    t = Math.min(Math.max(x, D.t0), D.t1 - EPS);
    const progressPc = span > 0 ? Math.max(0, Math.min(100, (t - D.t0) / span * 100)) : 0;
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
    if (loc || away) {
      if (mode === 'frame') frame(loc);
      else if (loc && mode === 'follow' && !map.getBounds().pad(-0.1).contains([loc.lat, loc.lon])) map.panTo([loc.lat, loc.lon]);
    }
    // Only the place he is in is named (both ends while travelling): other names would clutter the map.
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
      dots[i].getElement()?.classList.toggle('prev', prev.has(s.id) && !active.has('locations' + s.id));
      dots[i].getTooltip()?.getElement()?.classList.toggle('ahead', !named.has(s.id));
    });
    const y0 = Math.floor(t);
    for (const b of $('tracks').querySelectorAll('button[data-k]')) {
      const e = byKey[b.dataset.k];
      b.classList.toggle('on', b.dataset.k.startsWith('locations') ? active.has(b.dataset.k) : e.a < y0 + 1 && e.b > y0);
    }
    $('tracks').style.setProperty('--now', pc(t));
    if (D.createUrls && $('add-letter')) $('add-letter').href = D.createUrls.letters.replace('year=9999', 'year=' + Math.floor(t)); // "+ Letter" in the year in view
    // The place and dates sit discreetly on the map, in both modes.
    const sc = scene(), caps = sc && sc.kind !== 'travel' ? [...new Set(sc.group.map(x => x.caption).filter(Boolean))] : [];
    $('caption').innerHTML = Cards.placeCaption(where, when, caps.join(' · '), links, !!away);
    showPlace(sc);
    history.replaceState(null, '', '#' + (away ? 'locations' + away.id : t.toFixed(3)));
  }

  // Start at the step in the URL (#letters12, after editing it), or the date (#1613.5), else the first step.
  const fromHash = parseFloat(location.hash.slice(1)), atStep = steps.findIndex(st => st.key === location.hash.slice(1));
  if (atStep >= 0) go(atStep);
  else if (Number.isFinite(fromHash)) { setT(fromHash); syncStep(); }
  else if (steps.length) go(0);
  else setT(D.t0);
})();
