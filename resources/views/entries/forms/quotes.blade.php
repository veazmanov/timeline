<x-date-input label="Date it is about" :model="$entry" />
<x-field name="text" label="Passage" :model="$entry" required rows="6" hint="What the secondary literature says. In Present mode it fills the screen, as a step of ← →." />
@include('entries.forms._source', ['placeholder' => 'p. 18'])
<x-field name="note" label="Note" :model="$entry" rows="3" />
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation: a step of ← → in Present mode</label>
