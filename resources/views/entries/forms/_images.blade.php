{{-- Pictures for a place, life event, letter or book, by link only (e.g. WebP files on drive.vjbe.net). Each can
     have a caption and a source from the timeline's references; neither is required. --}}
@php($imageSources = $subject->sources()->get())
<fieldset class="photos" @if ($entry instanceof App\Models\Publication) data-book-pictures @endif>
  <legend>Pictures <span class="opt">optional</span></legend>
  @if ($entry->exists && $entry->images->isNotEmpty())
    <div class="photo-list" data-gallery>
      @foreach ($entry->images as $img)
        <div class="photo" data-movable>
          <input type="hidden" name="order[]" value="{{ $img->id }}">
          <img src="{{ $img->url() }}" alt="{{ $img->caption }}" data-zoom data-caption="{{ $img->caption }}">
          <span class="move"><button type="button" data-move="-1" aria-label="Earlier in the slideshow" title="Earlier">←</button><button type="button" data-move="1" aria-label="Later in the slideshow" title="Later">→</button></span>
          <input name="captions[{{ $img->id }}]" value="{{ old('captions.'.$img->id, $img->caption) }}" placeholder="Caption" aria-label="Caption">
          @include('entries.forms._image-source', ['name' => 'image_sources['.$img->id.']', 'selected' => old('image_sources.'.$img->id, $img->source_id),
            'locName' => 'image_locators['.$img->id.']', 'locator' => old('image_locators.'.$img->id, $img->source_locator)])
          @if ($entry instanceof App\Models\Publication)
            <label class="check"><input type="radio" name="title_page" value="{{ $img->id }}" @checked($img->title_page)> Title page</label>
          @endif
          @isset($partRows)
            @include('entries.forms._part-select', ['name' => 'image_parts['.$img->id.']', 'selected' => (string) old('image_parts.'.$img->id, $partOf($img->part_id)), 'label' => $partWords['from']])
          @endisset
          <button type="button" class="link bad remove" data-remove="{{ route('entries.remove', [$subject, $type, $entry->id, 'images', $img->id]) }}">Remove</button>
        </div>
      @endforeach
    </div>
    @if ($entry instanceof App\Models\Publication)
      <label class="check"><input type="radio" name="title_page" value="" @checked($entry->images->doesntContain('title_page', true))> No title page</label>
      <small>The title page is where the book opens in Present mode, and always comes first; the others are its figures.</small>
    @endif
    @if ($entry->images->count() > 1)<small>← → change the order they appear in the slideshow.</small>@endif
  @endif
  <label class="field links"><span>Add by link <span class="opt">one per line; a caption, if you like, after a space</span></span>
    <textarea name="image_links" rows="3" placeholder="https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp Title page&#10;https://drive.vjbe.net/2026-12-13-kepler-solids.webp The nested solids">{{ old('image_links') }}</textarea>
    <small>{{ $hint ?? 'Title pages, figures, the letter itself.' }}</small>
  </label>
  @isset($partRows)
    @include('entries.forms._part-select', ['name' => 'image_links_part', 'selected' => (string) old('image_links_part', ''), 'label' => $partWords['newFrom']])
  @endisset
  {{-- where the new ones come from: one source for all of them (add them in batches if they come from different works) --}}
  @php($newSource = old('image_links_source', ''))
  <fieldset class="source-pick new-pics-source">
    <legend>Source of the new pictures <span class="opt">optional</span></legend>
    <div class="source-row">
      <label class="field"><span>Work</span>
        <select name="image_links_source" data-source-select>
          <option value="">— none —</option>
          @foreach ($imageSources as $s)<option value="{{ $s->id }}" @selected((string) $newSource === (string) $s->id)>{{ str_replace('*', '', $s->short) }}</option>@endforeach
          <option value="new" @selected($newSource === 'new')>＋ New reference…</option>
        </select></label>
      <label class="field loc"><span>Page, plate <span class="opt">optional</span></span>
        <input name="image_links_locator" value="{{ old('image_links_locator') }}" placeholder="plate 3"></label>
    </div>
    @if ($entry instanceof App\Models\Publication)
      <button type="button" class="secondary" data-new-reference @if ($newSource === 'new') hidden @endif>+ Add new picture source</button>
    @endif
    <div class="source-new" data-source-new @if ($newSource !== 'new') hidden @endif>
      <label class="field"><span>Short form</span>
        <input name="image_links_source_short" value="{{ old('image_links_source_short') }}" placeholder="Wikimedia Commons"></label>
      <label class="field"><span>Full citation <span class="opt">optional</span></span>
        <textarea name="image_links_source_full" rows="2">{{ old('image_links_source_full') }}</textarea></label>
    </div>
  </fieldset>
  @error('image_links')<p class="err">{{ $message }}</p>@enderror
  @error('image_links_source')<p class="err">{{ $message }}</p>@enderror
</fieldset>
