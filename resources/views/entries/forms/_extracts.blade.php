{{-- Passages from a publication, shown with it in Present mode, in the order given here. --}}
@php
  $rows = old('extracts', $entry->exists ? $entry->extracts->map(fn ($x) => $x->only(['id', 'text', 'translation', 'locator', 'source_id', 'source_locator']) + ['part' => $partOf($x->part_id)])->all() : []);
  $rows[] = ['text' => '']; // always one empty one to fill in
@endphp
<fieldset class="extracts">
  <legend>Extracts <span class="opt">optional</span></legend>
  <p class="hint">Wrap words in ==double equals== to highlight them and mute the surrounding text. Works in both the passage and its translation.</p>
  <div class="extract-list">
    @foreach (array_values($rows) as $i => $x)
      @include('entries.forms._extract', ['i' => $i, 'x' => $x])
    @endforeach
  </div>
  <template id="extract-template">@include('entries.forms._extract', ['i' => '__i__', 'x' => ['text' => '']])</template>
  <button type="button" class="secondary" data-add="extract-template">Add another extract</button>
  <small>Shown with the publication in Present mode. ↑ ↓ change the order; a blank extract is dropped.</small>
</fieldset>
