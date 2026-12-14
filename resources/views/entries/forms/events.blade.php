<x-date-input label="Date" :model="$entry" :circa="true" />
@php($wedding = old('kind', $entry->kind) === 'wedding')
<fieldset class="radios">
  <legend>Kind</legend>
  <label><input type="radio" name="kind" value="" data-kind-pick @checked(! $wedding)> Event</label>
  <label><input type="radio" name="kind" value="wedding" data-kind-pick @checked($wedding)> Wedding <small class="muted">shown as an invitation</small></label>
</fieldset>
{{-- one or the other, by kind (forms.js); the one that's off is disabled, so it isn't sent or asked for --}}
<fieldset class="by-kind" data-kind="" @if ($wedding) hidden disabled @endif>
  <x-field name="title" label="What happened" :model="$entry" required hint="Short, as it should appear in the presentation, e.g. Barbara dies" />
  <label class="check"><input type="checkbox" name="elsewhere" value="1" @checked(old('elsewhere', $entry->elsewhere))> Elsewhere: not in {{ $subject->name }}’s own life, but part of the story. Shown as “Meanwhile”, without an age. To put it on the map, add it as a place instead</label>
</fieldset>
<fieldset class="by-kind" data-kind="wedding" @if (! $wedding) hidden disabled @endif>
  <x-field name="name_1" label="First name on the invitation" :model="$entry" required maxlength="100" />
  <x-field name="name_2" label="Second name" :model="$entry" required maxlength="100" placeholder="Susanna Reuttinger" />
  <x-field name="place" label="Place" :model="$entry" list="wedding-places" autocomplete="off" placeholder="Eferding" />
  <datalist id="wedding-places">@foreach ($subject->places()->pluck('name') as $name)<option value="{{ $name }}">@endforeach</datalist>
</fieldset>
<x-field name="note" label="Notes" :model="$entry" rows="5" hint="Only shown in Edit mode" />
@include('entries.forms._source', ['label' => 'Source', 'placeholder' => 'p. 212'])
<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Shown in Present mode, e.g. Of typhus, brought into Prague by soldiers. Notes stay private." />
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation: a step of ← → in Present mode</label>
@include('entries.forms._images', ['hint' => 'A portrait, a document, a place.'])
