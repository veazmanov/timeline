@php
  $places = $suggest['places'];
  $blank = new App\Models\Location;
  $chosen = (string) old('place_id', $entry->place_id ?? ($places->isEmpty() ? 'new' : ''));
@endphp
<fieldset class="pick">
  <legend>Place</legend>
  <select name="place_id" data-pick aria-label="Place">
    @if ($places->isNotEmpty())<option value="">— choose a place —</option>@endif
    @foreach ($places as $p)
      <option value="{{ $p->id }}" @selected($chosen === (string) $p->id) @disabled(! $p->located())>{{ $p->name }}{{ $p->modern ? ' — '.$p->modern : '' }}{{ $p->located() ? '' : ' (no coordinates yet)' }}</option>
    @endforeach
    <option value="new" @selected($chosen === 'new')>＋ New place…</option>
  </select>
  @error('place_id')<p class="err">{{ $message }}</p>@enderror
  <div class="pick-new" data-pick-new @if ($chosen !== 'new') hidden @endif>
    <x-field name="place" label="Name" :model="$blank" autocomplete="off" hint="As the source names it, e.g. Graz" />
    <x-field name="modern" label="Where it is today" :model="$blank" hint="e.g. Styria, Austria" />
    <div class="latlon">
      <x-field name="lat" label="Latitude" :model="$blank" type="number" step="any" min="-90" max="90" />
      <x-field name="lon" label="Longitude" :model="$blank" type="number" step="any" min="-180" max="180" />
    </div>
    <div id="pick" class="pickmap" data-lat="{{ old('lat') }}" data-lon="{{ old('lon') }}"></div>
    <p class="hint">Click the map to set the coordinates.</p>
  </div>
  <small>Places are kept once, on the <a href="{{ route('places.index', $subject) }}">Places</a> page: correct a name or position there and every stay and letter follows.</small>
</fieldset>
<div class="dates">
  <x-date-input prefix="start" label="From" :model="$entry" />
  <x-date-input prefix="end" label="Until" :model="$entry" />
</div>
<p class="hint">A year or month on its own means the whole of it: “until 1600” runs to the end of 1600.</p>
<label class="check"><input type="checkbox" name="elsewhere" value="1" @checked(old('elsewhere', $entry->elsewhere))> Elsewhere: {{ $subject->name }} wasn’t there, but it’s part of the story (Tycho Brahe sees a comet). Shown as “Meanwhile at …”</label>
{{-- hidden while Elsewhere is ticked (responsive.css) --}}
<label class="check"><input type="checkbox" name="visit" value="1" @checked(old('visit', $entry->visit))> A visit: a trip away that takes over from the home base while it lasts</label>
<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Shown in Present mode under the place, e.g. Imperial mathematician at Rudolf II's court. Notes below stay private." />
@php
  $partRows = old('parts', $entry->exists ? $entry->parts->map(fn ($p) => ['key' => 'id:'.$p->id] + $p->only(['heading', 'caption']))->all() : []);
  $partOf = fn ($id) => $id ? 'id:'.$id : '';
  $partWords = ['legend' => 'Things to show here', 'heading' => 'Title', 'placeholder' => 'His calendar for 1595', 'pages' => false,
    'add' => 'Add a thing', 'whole' => '— the place itself —', 'from' => 'Shows', 'newFrom' => 'New pictures show',
    'hint' => 'Each with its own pictures and caption, e.g. “His calendar for 1595”, “The Stiftsschule”. In Present the place comes first (with pictures of the place itself), then → shows each thing in turn.'];
@endphp
@include('entries.forms._parts')
@include('entries.forms._images', ['hint' => 'A view of the town, a portrait, pages of a document. Say below each which thing it shows.'])
<x-field name="note" label="What happened there" :model="$entry" rows="5" />
@include('entries.forms._source', ['hint' => 'Leave empty to mark the stay as provisional.'])
<details class="more" @if ($errors->hasAny(['label', 'zoom_out']) || $entry->zoom_out) open @endif>
  <summary>More options</summary>
  <label class="field"><span>Side of the dot for the place name</span>
    <select name="label">
      @foreach (App\Models\Location::LABEL_SIDES as $side)
        <option @selected(old('label', $entry->label) === $side)>{{ $side }}</option>
      @endforeach
    </select>
    <small>Change it if the name overlaps a neighbour's on the map.</small>
  </label>
  <label class="field"><span>How much of the map to show</span>
    <select name="zoom_out">
      @foreach (App\Models\Location::ZOOMS as $i => $zoom)
        <option value="{{ $i }}" @selected((int) old('zoom_out', $entry->zoom_out) === $i)>{{ $zoom }}</option>
      @endforeach
    </select>
    <small>The map goes to this place and the one before it. Wider shows what lies around them, such as a border nearby.</small>
  </label>
</details>
@push('head')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
{
  const el = document.getElementById('pick'), lat = document.querySelector('[name=lat]'), lon = document.querySelector('[name=lon]');
  const has = el.dataset.lat !== '' && el.dataset.lon !== '';
  const map = L.map(el).setView(has ? [+el.dataset.lat, +el.dataset.lon] : [49, 11], has ? 8 : 4);
  map.attributionControl.setPrefix(false);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors', maxZoom: 19 }).addTo(map);
  const pin = L.circleMarker(has ? [+el.dataset.lat, +el.dataset.lon] : [0, 0], { radius: 7 });
  if (has) pin.addTo(map);
  const move = () => { if (lat.value !== '' && lon.value !== '') pin.setLatLng([+lat.value, +lon.value]).addTo(map); };
  lat.addEventListener('change', move); lon.addEventListener('change', move);
  // the map sits in the hidden "new place" part until that is chosen
  document.querySelector('[data-pick]').addEventListener('change', () => setTimeout(() => map.invalidateSize(), 0));
  map.on('click', e => {
    lat.value = e.latlng.lat.toFixed(4);
    lon.value = L.Util.wrapNum(e.latlng.lng, [-180, 180], true).toFixed(4);
    pin.setLatLng(e.latlng).addTo(map);
  });
}
</script>
@endpush
