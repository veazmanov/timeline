@extends('layouts.app')
@section('nav')
  @auth <a href="{{ route('subjects.create') }}">New subject</a> @endauth
@endsection
@section('content')
<div class="narrow">
  <h1>Timelines</h1>
  @forelse ($subjects as $s)
    <article class="subject-row">
      <h2><a href="{{ route('subjects.show', $s) }}">{{ $s->name }}</a> <span class="muted">{{ $s->lifespan() }}</span></h2>
      @if ($s->subtitle)<p class="muted">{{ $s->subtitle }}</p>@endif
      <p class="counts">
        {{ $s->locations_count }} {{ Str::plural('place', $s->locations_count) }} ·
        {{ $s->letters_count }} {{ Str::plural('letter', $s->letters_count) }} ·
        {{ $s->publications_count }} {{ Str::plural('publication', $s->publications_count) }} ·
        {{ $s->quotes_count }} {{ Str::plural('quote', $s->quotes_count) }}
        · <a href="{{ route('subjects.list', $s) }}">list</a>
      </p>
    </article>
  @empty
    <p>No timelines yet. @auth <a href="{{ route('subjects.create') }}">Start one</a>. @else Sign in to start one. @endauth</p>
  @endforelse
</div>
@endsection
