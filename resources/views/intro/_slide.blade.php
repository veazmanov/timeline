<div class="extract intro-slide-row" data-movable>
  @if (! empty($s['id']))<input type="hidden" name="slides[{{ $i }}][id]" value="{{ $s['id'] }}">@endif
  <label class="field"><span>Heading</span>
    <input name="slides[{{ $i }}][heading]" value="{{ $s['heading'] ?? '' }}" placeholder="Kepler’s second wedding, 1613"></label>
  <label class="field"><span>Text <span class="opt">optional</span></span>
    <textarea name="slides[{{ $i }}][body]" rows="3" placeholder="Victor Azmanov · Descartes Colloquium">{{ $s['body'] ?? '' }}</textarea></label>
  <div class="extract-foot">
    <label class="field"><span>Picture <span class="opt">optional, by link</span></span>
      <input name="slides[{{ $i }}][image_link]" value="{{ $s['image_link'] ?? '' }}" placeholder="https://drive.vjbe.net/…webp"></label>
    <label class="field"><span>Its caption <span class="opt">optional</span></span>
      <input name="slides[{{ $i }}][image_caption]" value="{{ $s['image_caption'] ?? '' }}"></label>
  </div>
  <div class="extract-foot">
    <label class="field"><span>Its source <span class="opt">optional</span></span>
      <select name="slides[{{ $i }}][source_id]">
        <option value="">—</option>
        @foreach ($sources as $src)<option value="{{ $src->id }}" @selected((string) ($s['source_id'] ?? '') === (string) $src->id)>{{ str_replace('*', '', $src->short) }}</option>@endforeach
      </select></label>
    <label class="field loc"><span>Page, plate</span>
      <input name="slides[{{ $i }}][source_locator]" value="{{ $s['source_locator'] ?? '' }}"></label>
    <span class="move"><button type="button" data-move="-1" aria-label="Move up" title="Earlier">↑</button><button type="button" data-move="1" aria-label="Move down" title="Later">↓</button></span>
    <button type="button" class="link bad remove" data-remove="{{ ! empty($s['id']) ? route('intro.remove', [$subject, $s['id']]) : '' }}">Remove</button>
  </div>
</div>
