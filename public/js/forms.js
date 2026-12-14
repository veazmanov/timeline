// Form helpers: ← → / ↑ ↓ buttons move a [data-movable] item among its siblings (the order is saved
// as the order of the inputs), and [data-add] buttons add another copy of a <template>.
// Pickers: choosing "New …" in a list shows the fields for a new reference, place or person.
document.addEventListener('change', e => {
  const sel = e.target.closest('[data-source-select], [data-pick]');
  if (!sel) return;
  const box = sel.closest('fieldset').querySelector('[data-source-new], [data-pick-new]');
  box.hidden = sel.value !== 'new';
  if (!box.hidden) box.querySelector('input').focus();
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

// A book's contents, or a place's things to show: every "Part" list (for extracts and pictures) follows the headings above, as you type,
// in their order. A part ticked for removal drops out; whatever pointed at it goes back to the whole (book or place).
function syncParts() {
  const list = document.querySelector('[data-parts]');
  if (!list) return;
  const esc = s => s.replace(/[&<>"]/g, c => '&#' + c.charCodeAt(0) + ';');
  const parts = [...list.querySelectorAll('.part')]
    .filter(p => !p.querySelector('input[name$="[remove]"]')?.checked)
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
