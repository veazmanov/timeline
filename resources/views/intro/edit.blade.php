@extends('layouts.app', ['title' => 'Intro · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  <h1>Intro</h1>
  <p class="muted">Slides before the map in Present, to set the scene and introduce yourself: the title of the talk, who you are,
    the question. → goes through them, then the map begins. *Asterisks* for italics, ==equals signs== to highlight; a blank line starts a new paragraph.</p>
  <form method="post" action="{{ route('intro.update', $subject) }}" class="stack">
    @csrf @method('PUT')
    @php($rows = old('slides', $slides->map(fn ($s) => $s->only(['id', 'heading', 'body', 'image_link', 'image_caption', 'source_id', 'source_locator']))->all()))
    <div class="extract-list intro-list">
      @foreach (array_values($rows) as $i => $s)
        @include('intro._slide', ['i' => $i, 's' => $s])
      @endforeach
    </div>
    <template id="slide-template">@include('intro._slide', ['i' => '__i__', 's' => []])</template>
    <button type="button" class="secondary" data-add="slide-template">Add a slide</button>
    @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
    <p><button>Save</button> <a href="{{ route('subjects.show', $subject) }}">See it in Present</a></p>
  </form>
  <p class="muted">A picture’s caption and source are optional; add a new source on the <a href="{{ route('sources.index', $subject) }}">References</a> page.</p>
</div>
@endsection
