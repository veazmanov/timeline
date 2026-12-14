{{-- Pictures for a life event, letter or publication, by link only (e.g. WebP files on drive.vjbe.net).
     Existing ones, including any uploaded before uploads were switched off, can be captioned or removed. --}}
<fieldset class="photos">
  <legend>Pictures <span class="opt">optional</span></legend>
  @if ($entry->exists && $entry->images->isNotEmpty())
    <div class="photo-list" data-gallery>
      @foreach ($entry->images as $img)
        <div class="photo" data-movable>
          <input type="hidden" name="order[]" value="{{ $img->id }}">
          <img src="{{ $img->url() }}" alt="{{ $img->caption }}" data-zoom data-caption="{{ $img->caption }}">
          <span class="move"><button type="button" data-move="-1" aria-label="Earlier in the slideshow" title="Earlier">←</button><button type="button" data-move="1" aria-label="Later in the slideshow" title="Later">→</button></span>
          <input name="captions[{{ $img->id }}]" value="{{ old('captions.'.$img->id, $img->caption) }}" placeholder="Caption" aria-label="Caption">
          @if ($entry instanceof App\Models\Publication)
            <label class="check"><input type="radio" name="title_page" value="{{ $img->id }}" @checked($img->title_page)> Title page</label>
          @endif
          @isset($partRows)
            @include('entries.forms._part-select', ['name' => 'image_parts['.$img->id.']', 'selected' => (string) old('image_parts.'.$img->id, $partOf($img->part_id)), 'label' => $partWords['from']])
          @endisset
          <label class="check"><input type="checkbox" name="remove[]" value="{{ $img->id }}"> Remove</label>
        </div>
      @endforeach
    </div>
    @if ($entry instanceof App\Models\Publication)
      <label class="check"><input type="radio" name="title_page" value="" @checked($entry->images->doesntContain('title_page', true))> No title page</label>
      <small>The title page is where the book opens in Present mode, and always comes first; the others are its figures.</small>
    @endif
    @if ($entry->images->count() > 1)<small>← → change the order they appear in the slideshow.</small>@endif
  @endif
  <label class="field links"><span>Add by link <span class="opt">one per line, caption after a space</span></span>
    <textarea name="image_links" rows="3" placeholder="https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp Title page&#10;https://drive.vjbe.net/2026-12-13-kepler-solids.webp The nested solids">{{ old('image_links') }}</textarea>
    <small>{{ $hint ?? 'Title pages, figures, the letter itself.' }}</small>
  </label>
  @isset($partRows)
    @include('entries.forms._part-select', ['name' => 'image_links_part', 'selected' => (string) old('image_links_part', ''), 'label' => $partWords['newFrom']])
  @endisset
  @error('image_links')<p class="err">{{ $message }}</p>@enderror
</fieldset>
