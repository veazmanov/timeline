// The cards Present shows over the map, as plain HTML: used by timeline.js (Present and the Edit map) and by
// preview.js (the live preview beside an entry's form), so both look the same. Everything here is the public face
// of an entry; private notes, sources and edit links are added by timeline.js in Edit mode.
window.Cards = (() => {
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  const rich = s => esc(s).replace(/\*([^\s*](?:[^*]*[^\s*])?)\*/g, '<em>$1</em>') // *italics*
    .replace(/==([^=\n](?:[^=]*?[^=\n])?)==/g, '<mark>$1</mark>'); // ==highlight==
  const hl = s => /==[^=\n][^=]*?==/.test(s || '') ? ' has-hl' : ''; // a text with highlights fades the rest
  const credit = im => im?.source ? ` <cite class="credit">${rich(im.source)}</cite>` : ''; // a picture's source, small
  const thumbs = (imgs, cls) => imgs.length ? `<div class="${cls}">${imgs.map((im, i) =>
    `<button data-i="${i}" title="${esc(im.caption || '')}"><img src="${esc(im.url)}" alt="${esc(im.caption || '')}"></button>`).join('')}</div>` : '';

  // A letter, laid out like a Penny Post letter: dateline on the right, "To NAME" centred, the text, the sender in
  // brackets. ctx: { name: whose timeline it is, hisPlace: where he was living then }.
  function letter(l, ctx = {}) {
    const sent = l.direction !== 'received';
    const from = l.sentFrom || (sent ? ctx.hisPlace : l.place);
    const to = sent ? l.correspondent : (ctx.name || '');
    const signed = sent ? (ctx.name || '') : l.correspondent;
    return `<p class="sh-date">${from ? esc(from) + ', ' : ''}${esc(l.when)}</p>
      <p class="sh-addr"><span class="to">To</span><span class="name">${esc(to)}</span>${sent && l.place ? `<span class="where">${esc(l.place)}</span>` : ''}</p>
      ${l.caption ? `<p class="sh-cap">${rich(l.caption)}</p>` : ''}
      ${l.body ? `<p class="sh-body${hl(l.body)}">${rich(l.body.trim())}</p>` : ''}
      ${signed ? `<p class="sh-sign">[${esc(signed)}]</p>` : ''}
      ${l.bodyTranslation ? `<p class="sh-body sh-trans${hl(l.bodyTranslation)}">${rich(l.bodyTranslation.trim())}</p>` : ''}
      ${thumbs(l.images || [], 'sh-thumbs')}`;
  }

  // Secondary literature: the passage, large, with its citation as a footnote. extra: what goes after the date.
  function lit(e, extra = '') {
    return `<p class="lit-kind">Secondary literature · ${esc(e.when)}${extra}</p>
      <blockquote class="lit-q">${rich(e.text)}</blockquote>
      ${e.source_short ? `<p class="lit-cite">${rich(e.source_short)}</p>` : ''}
      ${e.source_full ? `<p class="lit-full">${rich(e.source_full)}</p>` : ''}`;
  }

  // A life event: its date and his age, the title, the caption, the first picture large and the rest as thumbnails.
  function event(e, ageText = '') {
    if (e.kind === 'wedding') return wedding(e);
    return `<div class="ov-kind">${e.elsewhere ? 'Meanwhile' : 'Life event'} · ${esc(e.when)}${e.elsewhere ? '' : esc(ageText)}</div>
      <h2>${esc(e.title)}</h2>
      ${e.caption ? `<p class="ov-cap">${rich(e.caption)}</p>` : ''}
      ${gallery(e.images || [])}`;
  }
  const gallery = imgs => `${imgs.length ? `<figure class="ov-main"><img src="${esc(imgs[0].url)}" alt=""><figcaption>${rich(imgs[0].caption || '')}${credit(imgs[0])}</figcaption></figure>` : ''}
      ${imgs.length > 1 ? `<div class="ov-thumbs">${imgs.map((im, i) => `<button data-i="${i}" class="${i ? '' : 'on'}"><img src="${esc(im.url)}" alt="${esc(im.caption || '')}"></button>`).join('')}</div>` : ''}`;

  // A wedding: an invitation, with the two names large, then the date in full ("circa April 1613") and the place.
  const FULL = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  function wedding(e) {
    const when = String(e.when || '').replace(/^c\. /, 'circa ').replace(/[A-Z][a-z]{2}/, m => FULL.find(x => x.startsWith(m)) || m);
    return `<div class="iv-in"><p class="iv-small">The wedding of</p>
      <h2 class="iv-names"><span>${esc(e.name1)}</span><i>&amp;</i><span>${esc(e.name2)}</span></h2>
      <p class="iv-orn" aria-hidden="true">❦</p>
      <p class="iv-when">${esc(when)}</p>
      ${e.place ? `<p class="iv-where">${esc(e.place)}</p>` : ''}
      ${e.caption ? `<p class="iv-cap">${rich(e.caption)}</p>` : ''}
      ${gallery(e.images || [])}</div>`;
  }

  // A book: an extract, the title page side (title, byline, caption, contents, extracts from the whole book),
  // and a part's own page.
  const extract = x => `<blockquote class="bk-extract">${x.locator ? `<span class="loc">${esc(x.locator)}</span>` : ''}<p class="orig">${rich(x.text)}</p>${x.translation ? `<p class="trans">${rich(x.translation)}</p>` : ''}</blockquote>`;
  const ofPart = (list, part) => (list || []).filter(x => (x.part ?? null) === part);
  function bookFront(e, ctx = {}) {
    const parts = e.parts || [], xs = ofPart(e.extracts, null);
    return `<h1><cite>${esc(e.full)}</cite></h1>
      ${e.translated ? `<p class="bk-tr">${esc(e.translated)}</p>` : ''}
      <p class="bk-byline">${esc(ctx.name || '')} <span>· ${ctx.place ? esc(ctx.place) + ', ' : ''}${esc(e.when)}</span></p>
      ${e.caption ? `<p class="bk-note">${rich(e.caption)}</p>` : ''}
      ${parts.length ? `<nav class="bk-toc"><h2>Contents</h2><ol>${parts.map((p, i) =>
        `<li><button data-page="${i + 1}"><span class="h">${rich(p.heading)}</span>${p.locator ? `<span class="loc">${esc(p.locator)}</span>` : ''}</button></li>`).join('')}</ol></nav>` : ''}
      ${xs.length ? `<div class="bk-extracts"><h2>Extracts</h2>${xs.map(extract).join('')}</div>` : ''}`;
  }
  function bookPart(e, k) {
    const parts = e.parts || [], part = parts[k - 1], xs = ofPart(e.extracts, part.id);
    return `<p class="bk-running"><cite>${esc(e.title)}</cite> <span>${k} / ${parts.length}</span></p>
      <h1 class="bk-part">${rich(part.heading)}</h1>
      ${part.locator ? `<p class="bk-pages">${esc(part.locator)}</p>` : ''}
      ${part.caption ? `<p class="bk-note">${rich(part.caption)}</p>` : ''}
      ${xs.length ? `<div class="bk-extracts">${xs.map(extract).join('')}</div>` : ''}
      <p class="bk-turn"><button data-page="0">Contents</button>${k < parts.length ? `<button data-page="${k + 1}">${rich(parts[k].heading)} →</button>` : ''}</p>`;
  }

  // A place: the caption on the map (place, dates, caption).
  // meanwhile: a place in the story where the person wasn't.
  function placeCaption(where, when, caption, links = '', meanwhile = false) {
    return `${meanwhile ? '<span class="mw">Meanwhile at</span> ' : ''}<b>${esc(where)}</b> <span>${esc(when)}</span>${links}${caption ? `<div class="cap">${rich(caption)}</div>` : ''}`;
  }

  // A date as the app writes it: "13 Aug 1597", "Aug 1597", "1597", with "c." for a guess.
  const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const dateLabel = (y, m, d, circa) => !y ? '' : (circa ? 'c. ' : '') + [m && d ? d : null, m ? MONTHS[m - 1] : null, y].filter(Boolean).join(' ');

  return { esc, rich, hl, credit, letter, lit, event, extract, ofPart, bookFront, bookPart, placeCaption, dateLabel };
})();
