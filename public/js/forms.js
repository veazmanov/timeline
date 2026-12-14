// Form helpers: ← → / ↑ ↓ buttons move a [data-movable] item among its siblings (the order is saved
// as the order of the inputs), and [data-add] buttons add another copy of a <template>.
// [data-remove] takes an item out at once, with an Undo (its value: the address to delete it at; empty if not saved yet).
// Pickers: choosing "New …" in a list shows the fields for a new reference, place or person.
document.addEventListener('change', e => {
  const sel = e.target.closest('[data-source-select], [data-pick]');
  if (!sel) return;
  const box = sel.closest('fieldset').querySelector('[data-source-new], [data-pick-new]');
  box.hidden = sel.value !== 'new';
  const add = sel.closest('fieldset').querySelector('[data-new-reference]');
  if (add) add.hidden = !box.hidden;
  if (!box.hidden) box.querySelector('input').focus();
});
document.addEventListener('click', e => {
  const button = e.target.closest('[data-new-reference]');
  if (!button) return;
  const select = button.closest('fieldset').querySelector('[data-source-select]');
  select.value = 'new';
  select.dispatchEvent(new Event('change', { bubbles: true }));
});
// An event's kind: show (and send) the fields of the one picked.
document.addEventListener('change', e => {
  if (!e.target.matches('[data-kind-pick]')) return;
  e.target.form.querySelectorAll('[data-kind]').forEach(f => { f.hidden = f.disabled = f.dataset.kind !== e.target.value; });
});
document.addEventListener('click', e => {
  const mv = e.target.closest('[data-move]');
  if (mv) {
    const item = mv.closest('[data-movable]');
    const other = +mv.dataset.move < 0 ? item.previousElementSibling : item.nextElementSibling;
    if (other?.matches('[data-movable]')) {
      +mv.dataset.move < 0 ? other.before(item) : other.after(item);
      mv.focus();
    }
    return;
  }
  const add = e.target.closest('[data-add]');
  if (add) {
    const tpl = document.getElementById(add.dataset.add);
    const list = add.parentElement.querySelector('.extract-list') || add.previousElementSibling;
    const n = 'n' + Date.now();
    list.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__i__', n));
    (list.lastElementChild.querySelector('textarea') || list.lastElementChild.querySelector('input:not([type=hidden])'))?.focus();
    syncParts();
  }
});

// Remove: the item goes from the timeline and from the form there and then; the rest of the form stays as typed, unsaved.
// An Undo under the list puts it back where it was (History has it too, later).
document.addEventListener('click', async e => {
  const btn = e.target.closest('[data-remove]');
  if (!btn) return;
  const item = btn.closest('[data-movable]'), list = item.parentElement;
  const send = async (url, method) => {
    const r = await fetch(url, { method, headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } });
    if (!r.ok) throw r;
    return r.json();
  };
  const changed = () => list.dispatchEvent(new Event('change', { bubbles: true })); // the part lists and the preview follow
  const note = document.createElement('p');
  note.className = 'removed'; note.setAttribute('role', 'status');
  const fail = text => { note.textContent = text; list.after(note); };

  const typed = [...item.querySelectorAll('input:not([type=hidden]):not([type=radio]), textarea')].map(x => x.value.trim()).find(Boolean);
  let undo = null;
  btn.disabled = true;
  try {
    if (btn.dataset.remove) undo = (await send(btn.dataset.remove, 'DELETE')).undo;
  } catch (err) {
    return fail('Couldn’t remove that. Reload the page and try again.');
  } finally { btn.disabled = false; }

  // What pointed at a removed part (extracts, pictures), to point back at it on undo.
  const key = item.querySelector('[data-part-key]')?.value;
  const pointing = key ? [...document.querySelectorAll('[data-part-select]')].filter(s => s.value === key) : [];
  const gap = document.createComment('');
  item.replaceWith(gap);
  changed();
  if (!undo && !typed) return; // an empty new row: nothing to bring back

  note.textContent = `Removed${typed ? ` “${typed.length > 60 ? typed.slice(0, 60) + '…' : typed}”` : ''}. `;
  const back = document.createElement('button');
  back.type = 'button'; back.className = 'link'; back.textContent = 'Undo';
  back.onclick = async () => {
    back.disabled = true;
    try { if (undo) await send(undo, 'POST'); } catch (err) { return fail('Couldn’t undo that here: see History.'); }
    gap.replaceWith(item);
    note.remove();
    changed();
    pointing.forEach(s => { s.value = key; });
  };
  note.append(back);
  list.after(note);
});

// A book's contents, or a place's things to show: every "Part" list (for extracts and pictures) follows the headings above, as you type,
// in their order. A removed part drops out; whatever pointed at it goes back to the whole (book or place).
function syncParts() {
  const list = document.querySelector('[data-parts]');
  if (!list) return;
  const esc = s => s.replace(/[&<>"]/g, c => '&#' + c.charCodeAt(0) + ';');
  const parts = [...list.querySelectorAll('.part')]
    .map(p => [p.querySelector('[data-part-key]').value, p.querySelector('[data-part-heading]').value.trim()])
    .filter(([, heading]) => heading);
  document.querySelectorAll('[data-part-select]').forEach(sel => {
    const keep = sel.value;
    sel.innerHTML = `<option value="">${esc(sel.options[0]?.textContent || '—')}</option>` // "the book as a whole", "the place itself"
      + parts.map(([key, heading]) => `<option value="${esc(key)}">${esc(heading)}</option>`).join('');
    sel.value = parts.some(([key]) => key === keep) ? keep : '';
  });
}
document.addEventListener('input', e => { if (e.target.closest('[data-parts]')) syncParts(); });
document.addEventListener('change', e => { if (e.target.closest('[data-parts]')) syncParts(); });
document.addEventListener('click', e => { if (e.target.closest('[data-parts] [data-move]')) setTimeout(syncParts); });
