<x-date-input label="Date" :model="$entry" :required="false" :circa="true" />
<label class="field"><span>Chapter <span class="opt">required if undated</span></span>
  <select name="chapter_id">
    <option value="">— choose if no date —</option>
    @foreach ($suggest['chapters'] as $chapter)
      <option value="{{ $chapter->id }}" @selected((string) old('chapter_id', $entry->chapter_id) === (string) $chapter->id)>{{ $chapter->title }} ({{ $chapter->start_year }}–{{ $chapter->end_year }})</option>
    @endforeach
  </select>
  @error('chapter_id')<p class="err">{{ $message }}</p>@enderror
  <small>For an undated document, this sets where it appears in the timeline and presentation. Dated documents are placed by date.</small>
  @if ($suggest['chapters']->isEmpty())<small><a href="{{ route('chapters.create', $subject) }}">Add a chapter</a> first to place an undated document.</small>@endif
</label>
<x-field name="title" label="Title" :model="$entry" maxlength="255" hint="Optional, e.g. Decree on calendar reform" />
<x-field name="recipient" label="To / from" :model="$entry" maxlength="255" hint="Optional; leave blank when it is not addressed to someone." />
<x-field name="body" label="Text" :model="$entry" required rows="12" hint="The document text. Put ==two equals signs== around the passages that matter: in Present they stand out and the rest fades." />
@include('entries.forms._source', ['label' => 'Source / reference', 'placeholder' => 'p. 18, fol. 23r, no. 669', 'hint' => 'Where you found this document; add a page, folio, or catalogue number.'])
<x-field name="caption" label="Caption" :model="$entry" maxlength="500" hint="Optional context shown with the document." />
<label class="check"><input type="hidden" name="present" value="0"><input type="checkbox" name="present" value="1" @checked(old('present', $entry->present ?? true))> In the presentation</label>
@include('entries.forms._images', ['hint' => 'A scan or photograph of the document.'])
