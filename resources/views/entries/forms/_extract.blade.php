<div class="extract" data-movable>
  @if (! empty($x['id']))<input type="hidden" name="extracts[{{ $i }}][id]" value="{{ $x['id'] }}">@endif
  <label class="field"><span>Passage</span>
    <textarea name="extracts[{{ $i }}][text]" rows="3" placeholder="Ad maiorem Dei gloriam…">{{ $x['text'] ?? '' }}</textarea></label>
  <label class="field"><span>Translation <span class="opt">optional</span></span>
    <textarea name="extracts[{{ $i }}][translation]" rows="2">{{ $x['translation'] ?? '' }}</textarea></label>
  <div class="extract-foot">
    <label class="field"><span>Where <span class="opt">optional</span></span>
      <input name="extracts[{{ $i }}][locator]" value="{{ $x['locator'] ?? '' }}" placeholder="p. 12, ch. 3"></label>
    @isset($partRows)
      @include('entries.forms._part-select', ['name' => 'extracts['.$i.'][part]', 'selected' => (string) ($x['part'] ?? '')])
    @endisset
    <span class="move"><button type="button" data-move="-1" aria-label="Move up" title="Earlier">↑</button><button type="button" data-move="1" aria-label="Move down" title="Later">↓</button></span>
    <button type="button" class="link bad remove" data-remove="{{ ! empty($x['id']) ? route('entries.remove', [$subject, $type, $entry->id, 'extracts', $x['id']]) : '' }}">Remove</button>
  </div>
  @error("extracts.$i.text")<p class="err">{{ $message }}</p>@enderror
</div>
