<x-date-input label="Date" :model="$entry" />
<x-field name="title" label="What happened" :model="$entry" required hint="Short, as it should appear in the presentation, e.g. Barbara dies" />
<x-field name="note" label="Notes" :model="$entry" rows="5" hint="Only shown in Edit mode" />
@include('entries.forms._images', ['hint' => 'a portrait, a document, a place. JPEG, PNG or WebP.'])
