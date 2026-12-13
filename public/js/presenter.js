// The presenter view: a second window on your own screen. It drives Present (the window on the projector)
// over a BroadcastChannel, and shows the step on screen, what comes next, your notes, and the secondary lit
// to read out after this step. Both windows must be open in the same browser.
(() => {
  const D = JSON.parse(document.getElementById('tl-data').textContent), $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  const rich = s => esc(s).replace(/\*([^\s*](?:[^*]*[^\s*])?)\*/g, '<em>$1</em>').replace(/==([^=\n][^=]*?)==/g, '<mark>$1</mark>');
  const KIND = { place: 'Place', events: 'Life event', letters: 'Letter', publications: 'Book', quotes: 'Secondary lit' };
  const inShow = e => e.present !== false;

  // Every entry by its step key ("letters12", "locations5").
  const byKey = {};
  for (const [type, items] of Object.entries(D.tracks)) for (const e of items) byKey[type + e.id] = e;

  const bc = new BroadcastChannel('timeline-' + D.channel);
  let steps = [], si = -1, closed = false, heard = false;
  const send = m => bc.postMessage(m);

  // ---------- what to show for a step ----------
  const titleOf = (st, e) => st.kind === 'place' ? e.place : st.kind === 'publications' ? (e.full || e.title) : e.title;
  const notesOf = e => e.note || e.summary || '';
  const highlights = text => [...String(text || '').matchAll(/==([^=\n][^=]*?)==/g)].map(m => m[1]);
  function card(st, big) {
    if (!st) return '<p class="muted">The end.</p>';
    const e = byKey[st.key] || {};
    const hl = st.kind === 'letters' ? highlights(e.body) : [];
    return `<div class="pv-card t-${st.kind === 'place' ? 'locations' : st.kind}">
      <p class="pv-kind">${KIND[st.kind] || ''} · ${esc(e.when)}</p>
      <h3>${st.kind === 'publications' ? `<cite>${esc(titleOf(st, e))}</cite>` : esc(titleOf(st, e))}</h3>
      ${e.caption ? `<p class="pv-cap">${rich(e.caption)}</p>` : ''}
      ${big && notesOf(e) ? `<p class="pv-notes"><span>Your notes</span> ${rich(notesOf(e))}</p>` : ''}
      ${big && hl.length ? `<div class="pv-hl"><span>Highlighted</span>${hl.map(h => `<p>${rich(h)}</p>`).join('')}</div>` : ''}
      ${big && st.kind === 'quotes' ? `<blockquote class="pv-q">${rich(e.text)}</blockquote>${e.source_short ? `<p class="pv-cite">${rich(e.source_short)}</p>` : ''}` : ''}
    </div>`;
  }
  // Secondary lit that isn't a step of its own: each passage after the last step on or before its date.
  function passagesAfter(j) {
    const keys = new Set(steps.map(st => st.key));
    return D.tracks.quotes.filter(q => inShow(q) && !keys.has('quotes' + q.id)).filter(q => {
      let k = -1; steps.forEach((st, i) => { if (st.a <= q.a) k = i; });
      return Math.max(k, 0) === Math.max(j, 0) && (j >= 0 || k < 0);
    });
  }

  function render() {
    $('pv-pos').textContent = steps.length ? `${si + 1} of ${steps.length}` : '';
    $('pv-prev').disabled = si <= 0;
    $('pv-next').disabled = si >= steps.length - 1 && !closed;
    const st = steps[si];
    $('pv-now').innerHTML = st ? card(st, true) + (closed ? '<p class="pv-closed">The book is closed: → opens it.</p>' : '') : '<p class="muted">Not started.</p>';
    const read = passagesAfter(si);
    $('pv-read').innerHTML = read.length ? `<h2 class="pv-label">Read out now</h2>` + read.map(q =>
      `<div class="pv-read"><blockquote class="pv-q">${rich(q.text)}</blockquote>${q.source_short ? `<p class="pv-cite">${rich(q.source_short)}</p>` : ''}${q.note ? `<p class="pv-notes"><span>Your notes</span> ${rich(q.note)}</p>` : ''}</div>`).join('') : '';
    $('pv-next-card').innerHTML = closed ? `<div class="pv-card"><p class="pv-kind">Same step</p><h3>Open the book</h3></div>` : card(steps[si + 1], false);
    $('pv-steps').innerHTML = steps.map((s, j) => {
      const e = byKey[s.key] || {};
      return `<li class="${j === si ? 'on' : ''} t-${s.kind === 'place' ? 'locations' : s.kind}"><button data-j="${j}"><span>${esc(e.when)}</span> ${esc(titleOf(s, e))}</button></li>`;
    }).join('');
    $('pv-steps').querySelector('.on')?.scrollIntoView({ block: 'nearest' });
  }

  bc.onmessage = ({ data: m }) => {
    if (m.type !== 'state') return;
    heard = true; $('pv-alone').hidden = true;
    steps = m.steps; si = m.si; closed = m.closed;
    render();
  };
  send({ type: 'hello' });
  setTimeout(() => { if (!heard) $('pv-alone').hidden = false; }, 1200);
  $('pv-open').onclick = () => { window.open(D.presentUrl, 'audience'); setTimeout(() => send({ type: 'hello' }), 1500); };

  // ---------- moving: buttons, the list, the keyboard or a clicker ----------
  const next = () => { startTimer(); send({ type: 'next' }); };
  const prev = () => send({ type: 'prev' });
  $('pv-next').onclick = next; $('pv-prev').onclick = prev;
  $('pv-steps').addEventListener('click', ev => { const b = ev.target.closest('button[data-j]'); if (b) send({ type: 'go', j: +b.dataset.j }); });
  document.addEventListener('keydown', ev => {
    if (ev.metaKey || ev.ctrlKey || ev.altKey) return;
    if (['ArrowRight', 'PageDown', ' '].includes(ev.key)) { ev.preventDefault(); next(); }
    else if (['ArrowLeft', 'PageUp'].includes(ev.key)) { ev.preventDefault(); prev(); }
    else if (ev.key === 't' || ev.key === 'T') toggleTimer();
    else if (ev.key === 'r' || ev.key === 'R') resetTimer();
  });

  // ---------- clock and timer ----------
  let started = null, banked = 0; // ms
  const elapsed = () => banked + (started ? Date.now() - started : 0);
  const fmt = ms => { const s = Math.floor(ms / 1000), h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60;
    return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(s % 60).padStart(2, '0'); };
  function startTimer() { if (!started && !banked) { started = Date.now(); tick(); } }
  function toggleTimer() { if (started) { banked = elapsed(); started = null; } else started = Date.now(); tick(); }
  function resetTimer() { started = null; banked = 0; tick(); }
  function tick() {
    $('pv-timer').textContent = fmt(elapsed());
    $('pv-start').textContent = started ? 'Pause' : banked ? 'Go on' : 'Start';
    $('pv-clock').textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }
  $('pv-start').onclick = toggleTimer; $('pv-reset').onclick = resetTimer;
  setInterval(tick, 1000); tick();
  render();
})();
