@extends('layouts.app', ['title' => 'Settings · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  <h1>{{ $subject->name }}</h1>
  <div class="privlink">
    <span>View-only link: share this one</span>
    <input readonly value="{{ route('subjects.view', $subject) }}" id="viewlink" onclick="this.select()">
    <button type="button" class="secondary" onclick="navigator.clipboard?.writeText(document.getElementById('viewlink').value).then(() => this.textContent = 'Copied')">Copy</button>
    <small>The presentation only. Nobody with it can change anything or find the edit link.</small>
  </div>
  <div class="privlink">
    <span>Edit link: keep this one to yourself</span>
    <input readonly value="{{ route('subjects.show', $subject) }}" id="privlink" onclick="this.select()">
    <button type="button" class="secondary" onclick="navigator.clipboard?.writeText(document.getElementById('privlink').value).then(() => this.textContent = 'Copied')">Copy</button>
    <small>The only way back to editing this timeline. Anyone with it can change or delete everything.</small>
  </div>
  <p class="download"><a href="{{ route('subjects.text', $subject) }}" download>Download everything as a .txt file</a>
    <small class="muted">Every entry in date order, with notes and sources: for reading, printing or keeping.</small></p>
  <p class="download"><a href="{{ route('subjects.secondary-lit', $subject) }}" download>Download just the secondary lit as a .txt file</a>
    <small class="muted">Every passage in date order, with its date and citation, then the works cited.</small></p>
  <details class="form-part" @if ($errors->has('json')) open @endif>
    <summary>Add suggestions</summary>
    <form method="POST" action="{{ route('suggestions.store', $subject) }}" enctype="multipart/form-data" class="stack">
      @csrf
      <label class="field"><span>Paste a suggestions file</span>
        <textarea name="json" rows="5" placeholder='[ { "type": "event", "date": "1613-10-30", "title": "Marries Susanna Reuttinger" } ]'>{{ old('json') }}</textarea>
        <small>Or upload it: <input type="file" name="file" accept=".json,application/json"></small>
        @error('json')<span class="err">{{ $message }}</span>@enderror
      </label>
      <button>Add as suggestions</button>
      <small class="muted">They appear at the top of the Entries page, to confirm or reject one by one.</small>
    </form>
  </details>
  <form method="POST" action="{{ route('subjects.update', $subject) }}" class="stack">
    @csrf
    @method('PUT')
    <x-field name="name" label="Name" :model="$subject" required />
    <x-field name="subtitle" label="Subtitle" :model="$subject" />
    <x-field name="description" label="Description" :model="$subject" rows="4" />
    <div class="dates">
      <x-date-input prefix="born" label="Born" :model="$subject" :required="false" />
      <x-date-input prefix="died" label="Died" :model="$subject" :required="false" />
    </div>
    <label class="field"><span>Base map</span>
      <select name="basemap">
        @foreach (App\Models\Subject::BASEMAPS as $b => $label)
          <option value="{{ $b }}" @selected(old('basemap', $subject->basemap) === $b)>{{ $label }}</option>
        @endforeach
      </select>
      <small>The no-name maps show only the places you've entered. Picking coordinates for a location always uses OpenStreetMap.</small>
    </label>
    <label class="check"><input type="hidden" name="present_quotes" value="0"><input type="checkbox" name="present_quotes" value="1" @checked(old('present_quotes', $subject->present_quotes ?? false))>
      Show secondary lit in Present <small class="muted">Applies to the view-only link too. The Edit map has its own switch for this tab.</small></label>
    <input type="hidden" name="is_public" value="0">
    <label class="check"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $subject->is_public)) aria-describedby="public-help">
      List this timeline on the public home page</label>
    <p id="public-help" class="muted small">Anyone can open the view-only presentation. Removing it from the list keeps existing view-only links working.</p>
    <label class="check"><input type="hidden" name="present_pictures" value="0"><input type="checkbox" name="present_pictures" value="1" @checked(old('present_pictures', $subject->present_pictures ?? true))>
      Each picture full screen as the presentation goes on <small class="muted">→ shows the card, then each of its pictures full screen, then moves on. Off: pictures stay on the card (click one to see it full screen).</small></label>
    <button>Save</button>
  </form>

    <details class="danger">
      <summary>Delete this subject</summary>
      <form method="POST" action="{{ route('subjects.destroy', $subject) }}" class="stack">
        @csrf @method('DELETE')
        <p>This deletes {{ $subject->name }} with all its locations, letters, publications and secondary literature, for everyone with the link. Type <code>delete</code> to confirm.</p>
        <input name="confirm" autocomplete="off" aria-label="Type delete to confirm">
        @error('confirm')<p class="err">{{ $message }}</p>@enderror
        <button class="bad">Delete for good</button>
      </form>
    </details>
</div>
@endsection
