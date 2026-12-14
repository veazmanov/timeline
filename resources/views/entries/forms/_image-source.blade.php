{{-- Where a picture comes from, if you want to say: one of this timeline's references, with its page, plate or folio. --}}
<span class="img-source">
  <select name="{{ $name }}" aria-label="Source">
    <option value="">— no source —</option>
    @foreach ($imageSources as $s)<option value="{{ $s->id }}" @selected((string) $selected === (string) $s->id)>{{ str_replace('*', '', $s->short) }}</option>@endforeach
  </select>
  <input name="{{ $locName }}" value="{{ $locator }}" placeholder="p., plate, fol." aria-label="Page" class="img-loc">
</span>
