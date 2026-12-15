@php
  $people = $suggest['people'];
  $who = (string) old('person_id', $entry->person_id ?? ($people->isEmpty() ? 'new' : ''));
  $moreOpen = filled(old('caption', $entry->caption)) || filled(old('body_translation', $entry->body_translation)) || filled(old('publication_id', $entry->publication_id))
    || $entry->correspondent_place_id || $entry->sent_from_id || $entry->display_year !== null || $entry->display_place_id || ($entry->exists && $entry->images()->exists())
    || filled(old('caption')) || filled(old('body_translation')) || filled(old('publication_id'))
    || filled(old('correspondent_place_id')) || filled(old('sent_from_id')) || $errors->hasAny(['caption', 'body_translation', 'publication_id', 'correspondent_place_id', 'correspondent_lat', 'correspondent_lon', 'sent_from_id', 'display_year', 'display_month', 'display_day', 'display_place_id', 'images', 'images.*']);
  $notesOpen = filled(old('summary', $entry->summary)) || filled(old('url', $entry->url)) || $entry->source_id || $errors->hasAny(['summary', 'url', 'source_id']);
@endphp
<x-date-input label="Date" :model="$entry" :circa="true" />
<fieldset class="radios">
  <legend>Direction</legend>
  <label><input type="radio" name="direction" value="sent" @checked(old('direction', $entry->direction) === 'sent')> Sent by {{ $subject->name }}</label>
  <label><input type="radio" name="direction" value="received" @checked(old('direction', $entry->direction) === 'received')> Received by {{ $subject->name }}</label>
  @error('direction')<p class="err">{{ $message }}</p>@enderror
</fieldset>
<fieldset class="pick">
  <legend>Correspondent</legend>
  <select name="person_id" data-pick aria-label="Correspondent">
    @if ($people->isNotEmpty())<option value="">— choose —</option>@endif
    @foreach ($people as $p)<option value="{{ $p->id }}" @selected($who === (string) $p->id)>{{ $p->name }}{{ $p->place ? ' — '.$p->place->name : '' }}</option>@endforeach
    <option value="new" @selected($who === 'new')>＋ New person…</option>
  </select>
  @error('person_id')<p class="err">{{ $message }}</p>@enderror
  <div class="pick-new" data-pick-new @if ($who !== 'new') hidden @endif>
    <x-field name="correspondent" label="Name" :model="new App\Models\Letter" autocomplete="off" hint="Who it was to, or from" />
  </div>
  <small>People are kept once, on the <a href="{{ route('people.index', $subject) }}">People</a> page, with where each usually was.</small>
</fieldset>
<x-field name="body" label="Text" :model="$entry" rows="12" hint="The letter itself, in full, as written. Put ==two equals signs== around the passages that matter: in Present they stand out and the rest fades." />
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation: a step of ← → in Present mode</label>

<details class="form-part" @if ($moreOpen) open @endif>
  <summary>More: places, book, caption, translation, pictures</summary>
  <div class="appearance-fields"><h3>Where and when it appears</h3>
    <x-date-input label="Appearance date" prefix="display" :model="$entry" :required="false" />
    @include('entries.forms._pick-place', ['field' => 'display_place', 'label' => 'Appearance place', 'none' => '— infer from the timeline —'])
    <small>Leave these blank to use when and where the letter was written. If you set an appearance date and leave its place blank, the map uses the subject’s location then.</small>
  </div>
@include('entries.forms._pick-place', ['field' => 'correspondent_place', 'label' => 'Where the correspondent was', 'none' => '— where they usually were (from People) —', 'coords' => true])
@include('entries.forms._pick-place', ['field' => 'sent_from', 'label' => 'Sent from', 'none' => '— where the writer was (from the timeline) —'])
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

<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Under the address, e.g. Invites Bernegger to the wedding." />
<x-field name="body_translation" label="Translation" :model="$entry" rows="8" />
@include('entries.forms._images', ['hint' => 'The letter itself, or a page of an edition.'])
</details>

<details class="form-part" @if ($notesOpen) open @endif>
  <summary>Notes and sources <span class="opt">private</span></summary>
  <x-field name="summary" label="Summary" :model="$entry" rows="3" hint="Your own notes on it: shown in Edit mode only." />
  @include('entries.forms._source', ['label' => 'Edition', 'placeholder' => 'no. 669', 'hint' => 'The edition and the letter’s number in it, e.g. KGW 17, no. 669.'])
  <x-field name="url" label="Link" :model="$entry" type="url" />
</details>
