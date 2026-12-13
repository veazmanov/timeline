<x-date-input label="Date" :model="$entry" />
<fieldset class="radios">
  <legend>Direction</legend>
  <label><input type="radio" name="direction" value="sent" @checked(old('direction', $entry->direction) === 'sent')> Sent by {{ $subject->name }}</label>
  <label><input type="radio" name="direction" value="received" @checked(old('direction', $entry->direction) === 'received')> Received by {{ $subject->name }}</label>
  @error('direction')<p class="err">{{ $message }}</p>@enderror
</fieldset>
@php($from = old('sent_from', $entry->sent_from))
<label class="field"><span>Sent from <span class="opt">optional</span></span>
  <select name="sent_from">
    <option value="">— where the writer was (from the timeline) —</option>
    @foreach ($suggest['sentFrom'] as $place)<option @selected($from === $place)>{{ $place }}</option>@endforeach
    @if (filled($from) && ! $suggest['sentFrom']->contains($from))<option selected>{{ $from }}</option>@endif
  </select>
  <small>Heads the letter in Present mode. Left empty: where {{ $subject->name }} was at the time for a letter he sent, the correspondent's place for one he received.</small>
</label>
<x-field name="correspondent" label="Correspondent" :model="$entry" required hint="Who it was to, or from" list="correspondents" autocomplete="off" />
<datalist id="correspondents">@foreach ($suggest['correspondents'] as $c)<option value="{{ $c }}">@endforeach</datalist>
<x-field name="correspondent_place" label="Where the correspondent was" :model="$entry" list="letter-places" autocomplete="off"
  hint="e.g. Strasbourg. A place this timeline already has fills in its coordinates; a known correspondent fills in where they last were." />
<datalist id="letter-places">@foreach ($suggest['places'] as $name => $p)<option value="{{ $name }}">@endforeach</datalist>
<details class="more" @if ($errors->has('correspondent_lat') || $errors->has('correspondent_lon')) open @endif>
  <summary>Coordinates of that place</summary>
  <div class="latlon">
    <x-field name="correspondent_lat" label="Latitude" :model="$entry" type="number" step="any" min="-90" max="90" />
    <x-field name="correspondent_lon" label="Longitude" :model="$entry" type="number" step="any" min="-180" max="180" />
  </div>
</details>
@if ($suggest['publications']->isNotEmpty())
  <label class="field"><span>About a publication <span class="opt">optional</span></span>
    <select name="publication_id">
      <option value="">—</option>
      @foreach ($suggest['publications'] as $p)
        <option value="{{ $p->id }}" @selected((string) old('publication_id', $entry->publication_id) === (string) $p->id)>{{ $p->short_title ?: $p->title }} ({{ $p->year }})</option>
      @endforeach
    </select>
    <small>The letter then opens inside that book in Present mode, rather than as a step of its own.</small>
    @error('publication_id')<p class="err">{{ $message }}</p>@enderror
  </label>
@endif
<x-field name="summary" label="Summary" :model="$entry" rows="3" hint="Your own notes on it: private, shown in Edit mode only." />
<x-field name="body" label="Text" :model="$entry" rows="12" hint="The letter itself, in full. Shown in Present mode; a blank line starts a new paragraph." />
<x-field name="body_translation" label="Translation" :model="$entry" rows="8" />
@include('entries.forms._source', ['label' => 'Edition', 'placeholder' => 'no. 669', 'hint' => 'The edition and the letter’s number in it, e.g. KGW 17, no. 669.'])
<x-field name="url" label="Link" :model="$entry" type="url" />
<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Shown in Present mode, e.g. Invites Bernegger to the wedding. The summary stays private." />
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation: a step of ← → in Present mode</label>
@include('entries.forms._images', ['hint' => 'The letter itself, or a page of an edition.'])
@push('scripts')
<script>
{
  // A known place fills in its coordinates; a known correspondent fills in where they last were.
  const places = @json($suggest['places']), whereabouts = @json($suggest['whereabouts']);
  const who = document.querySelector('[name=correspondent]'), where = document.querySelector('[name=correspondent_place]');
  const lat = document.querySelector('[name=correspondent_lat]'), lon = document.querySelector('[name=correspondent_lon]');
  const fill = p => { if (p && p.lat != null) { lat.value = p.lat; lon.value = p.lon; } };
  where.addEventListener('change', () => fill(places[where.value.trim()]));
  who.addEventListener('change', () => {
    const w = whereabouts[who.value.trim()];
    if (w && !where.value.trim()) { where.value = w.place; fill(w); }
  });
}
</script>
@endpush
