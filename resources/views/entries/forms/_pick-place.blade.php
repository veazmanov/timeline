{{-- A place from the timeline's Places, or a new one. $field (e.g. sent_from), $label, $none: what "nothing chosen" means. --}}
@php
  $idField = $field.'_id';
  if ($field === 'correspondent_place') { $idField = 'correspondent_place_id'; }
  $chosen = (string) old($idField, $entry->{$idField});
  $blank = new App\Models\Letter;
@endphp
<fieldset class="pick">
  <legend>{{ $label }} <span class="opt">optional</span></legend>
  <select name="{{ $idField }}" data-pick aria-label="{{ $label }}">
    <option value="">{{ $none }}</option>
    @foreach ($suggest['places'] as $p)<option value="{{ $p->id }}" @selected($chosen === (string) $p->id)>{{ $p->name }}{{ $p->modern ? ' — '.$p->modern : '' }}</option>@endforeach
    <option value="new" @selected($chosen === 'new')>＋ New place…</option>
  </select>
  @error($idField)<p class="err">{{ $message }}</p>@enderror
  <div class="pick-new" data-pick-new @if ($chosen !== 'new') hidden @endif>
    <x-field :name="$field" label="Name" :model="$blank" autocomplete="off" />
    @if ($coords ?? false)
      <div class="latlon">
        <x-field :name="$field === 'correspondent_place' ? 'correspondent_lat' : $field.'_lat'" label="Latitude" :model="$blank" type="number" step="any" min="-90" max="90" />
        <x-field :name="$field === 'correspondent_place' ? 'correspondent_lon' : $field.'_lon'" label="Longitude" :model="$blank" type="number" step="any" min="-180" max="180" />
      </div>
      <small>Coordinates can wait: add them on the Places page later.</small>
    @endif
  </div>
</fieldset>
