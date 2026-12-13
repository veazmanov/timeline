<x-date-input label="Date" :model="$entry" />
<x-field name="title" label="What happened" :model="$entry" required hint="Short, as it should appear in the presentation, e.g. Barbara dies" />
<x-field name="note" label="Notes" :model="$entry" rows="5" hint="Only shown in Edit mode" />
@include('entries.forms._source', ['placeholder' => 'p. 212'])
<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Shown in Present mode, e.g. Of typhus, brought into Prague by soldiers. Notes stay private." />
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation: a step of ← → in Present mode</label>
@include('entries.forms._images', ['hint' => 'A portrait, a document, a place.'])
