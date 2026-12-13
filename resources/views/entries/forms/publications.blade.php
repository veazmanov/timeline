<x-date-input label="Date" :model="$entry" />
<x-field name="title" label="Title" :model="$entry" required rows="2" hint="As published, e.g. Astronomia nova" />
<x-field name="title_translated" label="Translated title" :model="$entry" hint="e.g. New Astronomy" />
<x-field name="short_title" label="Short title" :model="$entry" hint="Shown on the timeline, e.g. Astronomia nova" />
<x-field name="note" label="Note" :model="$entry" rows="4" />
<x-field name="url" label="Link" :model="$entry" type="url" />
@include('entries.forms._images', ['hint' => 'Title page, figures, a page or two. JPEG, PNG or WebP.'])
