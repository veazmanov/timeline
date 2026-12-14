{{-- Where a picture comes from, if you want to say: one of this timeline's references, with its page, plate or folio. --}}
<span class="img-source">
  @if ($entry instanceof App\Models\Publication)<span>Picture source</span>@endif
  <select name="{{ $name }}" aria-label="Source">
    <option value="">— no source —</option>
    @foreach ($imageSources as $s)<option value="{{ $s->id }}" @selected((string) $selected === (string) $s->id)>{{ str_replace('*', '', $s->short) }}</option>@endforeach
  </select>
  @if ($entry instanceof App\Models\Publication)<span>Page, plate or folio</span>@endif
  <input name="{{ $locName }}" value="{{ $locator }}" placeholder="p., plate, fol." aria-label="Page" class="img-loc">
</span>
