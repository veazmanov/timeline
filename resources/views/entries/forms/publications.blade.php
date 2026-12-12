<x-date-input label="Date" :model="$entry" />
<x-field name="title" label="Title" :model="$entry" required rows="2" />
<x-field name="short_title" label="Short title" :model="$entry" hint="Shown on the timeline, e.g. Astronomia nova" />
<x-field name="note" label="Note" :model="$entry" rows="4" />
<x-field name="url" label="Link" :model="$entry" type="url" />
