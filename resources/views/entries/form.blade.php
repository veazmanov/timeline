@php($label = $entry::label())
@extends('layouts.app', ['title' => ($entry->exists ? 'Edit ' : 'New ').$label.' · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="with-preview">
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
          onsubmit="return confirm('Delete this {{ $label }}? You can restore it from History.')">
      @csrf @method('DELETE')
      <button class="bad link">Delete this {{ $label }}</button>
    </form>
  @endif
</div>
{{-- What Present will show, redrawn as you type (preview.js, with the same cards as Present) --}}
<aside class="preview" data-preview aria-label="Preview">
  <p class="pv-label">As in Present</p>
  <div class="pv-stage"></div>
</aside>
</div>
{{-- one line on purpose: this page uses the short form of php blocks, which a long block would swallow --}}
@php($preview = ['type' => $type, 'name' => $subject->name, 'born' => ($b = $subject->born()?->start()) !== null ? (int) floor($b) : null, 'stays' => $subject->locations()->where('visit', false)->where('elsewhere', false)->orderBy('start_year')->get()->map(fn ($l) => ['y0' => $l->start_year, 'y1' => $l->end_year ?? $l->start_year, 'place' => $l->place])->values()])
<script type="application/json" id="preview-data">@json($preview)</script>
@endsection
@push('scripts')
<script src="{{ asset('js/cards.js') }}?v={{ filemtime(public_path('js/cards.js')) }}"></script>
<script src="{{ asset('js/preview.js') }}?v={{ filemtime(public_path('js/preview.js')) }}"></script>
@endpush
