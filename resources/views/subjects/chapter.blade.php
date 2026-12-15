@extends('layouts.app', ['title' => 'Chapter · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  <h1>{{ $chapter->exists ? 'Edit chapter' : 'New chapter' }}</h1>
  <form method="post" action="{{ $chapter->exists ? route('chapters.update', [$subject, $chapter]) : route('chapters.store', $subject) }}">
    @csrf
    @if ($chapter->exists) @method('put') @endif
    <x-field name="title" label="Heading" :model="$chapter" :required="true" maxlength="255" autofocus />
    <p class="hint">Entries in this period appear under the heading automatically. Only the title appears in Present. A year alone includes the whole year.</p>
    <div class="dates">
      <x-date-input prefix="start" label="From" :model="$chapter" />
      <x-date-input prefix="end" label="Through" :model="$chapter" />
    </div>
    <button>Save chapter</button>
    <a href="{{ route('subjects.entries', $subject) }}">Cancel</a>
  </form>
  @if ($chapter->exists)
    @error('chapter')<p class="err">{{ $message }}</p>@enderror
    <form method="post" action="{{ route('chapters.destroy', [$subject, $chapter]) }}" onsubmit="return confirm('Remove this heading? All entries will be kept.')">
      @csrf @method('delete')
      <button class="secondary">Delete chapter</button>
    </form>
  @endif
</div>
@endsection
