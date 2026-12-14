<x-date-input label="Date" :model="$entry" />
<x-field name="title" label="Title" :model="$entry" required rows="2" hint="As published, e.g. Astronomia nova" />
<x-field name="title_translated" label="Translated title" :model="$entry" hint="e.g. New Astronomy" />
<x-field name="short_title" label="Short title" :model="$entry" hint="Shown on the timeline, e.g. Astronomia nova" />
<x-field name="note" label="Note" :model="$entry" rows="4" />
<x-field name="url" label="Link" :model="$entry" type="url" />
@include('entries.forms._source', ['label' => 'Book source', 'bookSource' => true, 'placeholder' => 'p. 112', 'hint' => 'Choose a saved reference or add a new one here. Save the publication to keep the citation.'])
<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Shown in Present mode, e.g. The first two laws of planetary motion. Notes stay private." />
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation: a step of ← → in Present mode</label>
@php
  // The contents, as the form shows them: after a failed save what was typed, else the saved parts ("id:5").
  $partRows = old('parts', $entry->exists ? $entry->parts->map(fn ($p) => ['key' => 'id:'.$p->id] + $p->only(['heading', 'locator', 'caption']))->all() : []);
  $partOf = fn ($id) => $id ? 'id:'.$id : '';
  $partWords = ['legend' => 'Contents', 'heading' => 'Heading', 'placeholder' => 'Book I, ch. 3: On the nested solids', 'pages' => true,
    'add' => 'Add a part', 'whole' => '— the book as a whole —', 'from' => 'From', 'newFrom' => 'New pictures are from',
    'hint' => 'Headings, e.g. “Book I, ch. 3: On the nested solids”. Each extract and picture below can be put under one; Present opens the book at its title page and then turns to each part in turn.'];
@endphp
@include('entries.forms._parts')
@include('entries.forms._images', ['hint' => 'Two pictures on a page without text appear side by side. Add a source below to credit the new pictures.'])
@include('entries.forms._extracts')
