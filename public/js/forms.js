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
    list.lastElementChild.querySelector('textarea')?.focus();
  }
});
