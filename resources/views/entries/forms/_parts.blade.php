{{-- Parts of an entry, in order: a book's contents (chapters, sections), or the things to show at a place (his calendar,
     the school). Pictures (and a book's extracts) can each belong to one; in Present mode → goes through them in turn.
     $partWords has the words for each kind; $partRows the rows ("id:5" saved, "new:…" added here). --}}
<fieldset class="extracts parts">
  <legend>{{ $partWords['legend'] }} <span class="opt">optional</span></legend>
  <div class="extract-list part-list" data-parts>
    @foreach (array_values($partRows) as $i => $p)
      @include('entries.forms._part', ['i' => $i, 'p' => $p])
    @endforeach
  </div>
  <template id="part-template">@include('entries.forms._part', ['i' => '__i__', 'p' => ['key' => 'new:__i__']])</template>
  <button type="button" class="secondary" data-add="part-template">{{ $partWords['add'] }}</button>
  <small>{{ $partWords['hint'] }} ↑ ↓ change the order.</small>
</fieldset>
