<div class="extract" data-movable>
  @if (! empty($x['id']))<input type="hidden" name="extracts[{{ $i }}][id]" value="{{ $x['id'] }}">@endif
  <label class="field"><span>Passage</span>
    <textarea name="extracts[{{ $i }}][text]" rows="3" placeholder="Ad maiorem Dei gloriam…">{{ $x['text'] ?? '' }}</textarea></label>
  <label class="field"><span>Translation <span class="opt">optional</span></span>
    <textarea name="extracts[{{ $i }}][translation]" rows="2">{{ $x['translation'] ?? '' }}</textarea></label>
  <details class="extract-source" @if (!empty($x['source_id'])) open @endif>
    <summary>Source for this quotation <span class="opt">optional</span></summary>
    <div class="extract-source-fields">
      <label class="field"><span>Bibliography entry</span>
        <select name="extracts[{{ $i }}][source_id]">
          <option value="">— from the original book —</option>
          @foreach ($suggest['sources'] as $source)<option value="{{ $source->id }}" @selected((string) ($x['source_id'] ?? '') === (string) $source->id)>{{ str_replace('*', '', $source->short) }}</option>@endforeach
        </select>
      </label>
      <label class="field"><span>Page in this source</span>
        <input name="extracts[{{ $i }}][source_locator]" value="{{ $x['source_locator'] ?? '' }}" placeholder="p. 12 (blank means Preface)">
      </label>
    </div>
    @if ($suggest['sources']->isEmpty())<small>Add a bibliography entry on the <a href="{{ route('sources.index', $subject) }}">References</a> page first.</small>@endif
  </details>
  <div class="extract-foot">
    <label class="field"><span>Where in the original book <span class="opt">optional</span></span>
      <input name="extracts[{{ $i }}][locator]" value="{{ $x['locator'] ?? '' }}" placeholder="p. 12, ch. 3"></label>
    @isset($partRows)
      @include('entries.forms._part-select', ['name' => 'extracts['.$i.'][part]', 'selected' => (string) ($x['part'] ?? '')])
    @endisset
    <span class="move"><button type="button" data-move="-1" aria-label="Move up" title="Earlier">↑</button><button type="button" data-move="1" aria-label="Move down" title="Later">↓</button></span>
    <button type="button" class="link bad remove" data-remove="{{ ! empty($x['id']) ? route('entries.remove', [$subject, $type, $entry->id, 'extracts', $x['id']]) : '' }}">Remove</button>
  </div>
  @error("extracts.$i.source_id")<p class="err">{{ $message }}</p>@enderror
  @error("extracts.$i.source_locator")<p class="err">{{ $message }}</p>@enderror
  @error("extracts.$i.text")<p class="err">{{ $message }}</p>@enderror
</div>
