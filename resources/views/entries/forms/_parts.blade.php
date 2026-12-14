{{-- A book's contents: its parts (books, chapters, sections) in order. Extracts and pictures can each belong to one;
     in Present mode the open book goes through them in this order. --}}
<fieldset class="extracts parts">
  <legend>Contents <span class="opt">optional</span></legend>
  <div class="extract-list part-list" data-parts>
    @foreach (array_values($partRows) as $i => $p)
      @include('entries.forms._part', ['i' => $i, 'p' => $p])
    @endforeach
  </div>
  <template id="part-template">@include('entries.forms._part', ['i' => '__i__', 'p' => ['key' => 'new:__i__']])</template>
  <button type="button" class="secondary" data-add="part-template">Add a part</button>
  <small>Headings, e.g. “Book I, ch. 3: On the nested solids”. Each extract and picture below can be put under one;
    Present opens the book at its title page and then turns to each part in turn. ↑ ↓ change the order.</small>
</fieldset>
