<div class="extract part" data-movable>
  <input type="hidden" name="parts[{{ $i }}][key]" value="{{ $p['key'] }}" data-part-key>
  <label class="field"><span>{{ $partWords['heading'] }}</span>
    <input name="parts[{{ $i }}][heading]" value="{{ $p['heading'] ?? '' }}" placeholder="{{ $partWords['placeholder'] }}" data-part-heading></label>
  <div class="extract-foot">
    @if ($partWords['pages'])
    <label class="field"><span>Pages <span class="opt">optional</span></span>
      <input name="parts[{{ $i }}][locator]" value="{{ $p['locator'] ?? '' }}" placeholder="pp. 12–20"></label>
    @endif
    <label class="field part-cap"><span>Caption <span class="opt">shown in Present</span></span>
      <input name="parts[{{ $i }}][caption]" value="{{ $p['caption'] ?? '' }}" maxlength="1000"></label>
    <span class="move"><button type="button" data-move="-1" aria-label="Move up" title="Earlier">↑</button><button type="button" data-move="1" aria-label="Move down" title="Later">↓</button></span>
    <button type="button" class="link bad remove" data-remove="{{ str_starts_with($p['key'], 'id:') ? route('entries.remove', [$subject, $type, $entry->id, 'parts', substr($p['key'], 3)]) : '' }}">Remove</button>
  </div>
</div>
