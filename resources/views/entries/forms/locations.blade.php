<x-field name="place" label="Place" :model="$entry" required list="places" autocomplete="off"
  hint="As the source names it, e.g. Graz. A place already in this timeline fills in its coordinates." />
<datalist id="places">@foreach ($suggest['places'] as $name => $p)<option value="{{ $name }}">@endforeach</datalist>
<x-field name="modern" label="Where it is today" :model="$entry" hint="e.g. Styria, Austria" />
<div class="dates">
  <x-date-input prefix="start" label="From" :model="$entry" />
  <x-date-input prefix="end" label="Until" :model="$entry" />
</div>
<p class="hint">A year or month on its own means the whole of it: “until 1600” runs to the end of 1600.</p>
<div class="latlon">
  <x-field name="lat" label="Latitude" :model="$entry" type="number" step="any" min="-90" max="90" required />
  <x-field name="lon" label="Longitude" :model="$entry" type="number" step="any" min="-180" max="180" required />
</div>
<div id="pick" class="pickmap" data-lat="{{ old('lat', $entry->lat) }}" data-lon="{{ old('lon', $entry->lon) }}"></div>
<p class="hint">Click the map to set the coordinates.</p>
<label class="check"><input type="checkbox" name="visit" value="1" @checked(old('visit', $entry->visit))> A visit: a trip away that takes over from the home base while it lasts</label>
<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Shown in Present mode under the place, e.g. Imperial mathematician at Rudolf II's court. Notes below stay private." />
<x-field name="note" label="What happened there" :model="$entry" rows="5" />
<x-field name="source" label="Source" :model="$entry" hint="Leave empty to mark the stay as provisional" list="loc-sources" autocomplete="off" />
<datalist id="loc-sources">@foreach ($suggest['sources'] as $src)<option value="{{ $src }}">@endforeach</datalist>
<details class="more" @if ($errors->has('label')) open @endif>
  <summary>More options</summary>
  <label class="field"><span>Side of the dot for the place name</span>
    <select name="label">
      @foreach (App\Models\Location::LABEL_SIDES as $side)
        <option @selected(old('label', $entry->label) === $side)>{{ $side }}</option>
      @endforeach
    </select>
    <small>Change it if the name overlaps a neighbour's on the map.</small>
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
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors', maxZoom: 19 }).addTo(map);
  const pin = L.circleMarker(has ? [+el.dataset.lat, +el.dataset.lon] : [0, 0], { radius: 7 });
  if (has) pin.addTo(map);
  const move = () => { if (lat.value !== '' && lon.value !== '') pin.setLatLng([+lat.value, +lon.value]).addTo(map); };
  lat.addEventListener('change', move); lon.addEventListener('change', move);
  // Picking a place this timeline already has fills in its coordinates (and today's name, if empty).
  const known = @json($suggest['places']), placeEl = document.querySelector('[name=place]'), modernEl = document.querySelector('[name=modern]');
  placeEl.addEventListener('change', () => {
    const k = known[placeEl.value.trim()];
    if (!k) return;
    lat.value = k.lat; lon.value = k.lon; move();
    if (!modernEl.value && k.modern) modernEl.value = k.modern;
    map.setView([k.lat, k.lon], 8);
  });
  map.on('click', e => {
    lat.value = e.latlng.lat.toFixed(4);
    lon.value = L.Util.wrapNum(e.latlng.lng, [-180, 180], true).toFixed(4);
    pin.setLatLng(e.latlng).addTo(map);
  });
}
</script>
@endpush
