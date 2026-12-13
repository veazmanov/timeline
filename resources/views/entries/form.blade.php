@php($label = $entry::label())
@extends('layouts.app', ['title' => ($entry->exists ? 'Edit ' : 'New ').$label.' · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  @php($from = $from ?? old('from'))
  <p class="muted"><a href="{{ match ($from) { 'map' => route('subjects.map', $subject), 'present' => route('subjects.show', $subject).($entry->exists ? '#'.$entry::type().$entry->id : ''), default => route('subjects.entries', $subject) } }}">← {{ $from === 'present' ? 'Back to the presentation' : $subject->name }}</a></p>
  <h1>{{ $entry->exists ? 'Edit '.$label : 'New '.$label }}</h1>
  <form method="POST" class="stack"
        action="{{ $entry->exists ? route('entries.update', [$subject, $type, $entry->id]) : route('entries.store', [$subject, $type]) }}">
    @csrf
    @if ($entry->exists) @method('PUT') @endif
    @if (in_array($from, ['map', 'present'], true))<input type="hidden" name="from" value="{{ $from }}">@endif
    @include('entries.forms.'.$type)
    <div class="buttons">
      <button>{{ $entry->exists ? 'Save' : 'Add '.$label }}</button>
      @unless ($entry->exists)
        <button name="another" value="1" class="secondary">Add and add another</button>
      @endunless
    </div>
  </form>
  @if ($entry->exists)
    <form method="POST" action="{{ route('entries.destroy', [$subject, $type, $entry->id]) }}" class="delete"
          onsubmit="return confirm('Delete this {{ $label }} for good? This can\'t be undone.')">
      @csrf @method('DELETE')
      <button class="bad link">Delete this {{ $label }}</button>
    </form>
  @endif
</div>
@endsection
