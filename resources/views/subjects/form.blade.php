@extends('layouts.app', ['title' => $subject->exists ? 'Settings · '.$subject->name : 'New subject'])
@section('nav') @if ($subject->exists) @include('subjects._nav') @endif @endsection
@section('content')
<div class="narrow">
  <h1>{{ $subject->exists ? $subject->name : 'New subject' }}</h1>
  <form method="POST" action="{{ $subject->exists ? route('subjects.update', $subject) : route('subjects.store') }}" class="stack">
    @csrf
    @if ($subject->exists) @method('PUT') @endif
    <x-field name="name" label="Name" :model="$subject" required />
    <x-field name="slug" label="URL name" :model="$subject" required pattern="[a-z0-9][a-z0-9-]*" hint="Lowercase letters, digits and hyphens: /kepler" />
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
    <button>{{ $subject->exists ? 'Save' : 'Create' }}</button>
  </form>

  @if ($subject->exists)
    <details class="danger">
      <summary>Delete this subject</summary>
      <form method="POST" action="{{ route('subjects.destroy', $subject) }}" class="stack">
        @csrf @method('DELETE')
        <p>This deletes {{ $subject->name }} with all its locations, letters, publications and quotes. Type <code>{{ $subject->slug }}</code> to confirm.</p>
        <input name="confirm" autocomplete="off" aria-label="Type the URL name to confirm">
        @error('confirm')<p class="err">{{ $message }}</p>@enderror
        <button class="bad">Delete for good</button>
      </form>
    </details>
  @endif
</div>
@endsection
