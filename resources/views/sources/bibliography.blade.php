@extends('layouts.app', ['title' => 'Bibliography · '.$subject->name])
@section('nav')
  @if ($viewOnly)<a href="{{ route('subjects.view', $subject->view_code) }}">Timeline</a>@else @include('subjects._nav') @endif
@endsection
@section('content')
<div class="narrow bibliography">
  <div class="reference-heading"><h1>Bibliography</h1>@unless ($viewOnly)<span class="modes" role="group" aria-label="Reference mode"><a href="{{ route('sources.bibliography.edit', $subject) }}" class="on">Bibliography</a><a href="{{ route('sources.index', $subject) }}">Edit</a></span>@endunless</div>
  @if ($sources->isEmpty())<p>No references have been added yet.</p>@else
    <ol class="bibliography-list">
      @foreach ($sources as $source)
        <li id="source-{{ $source->id }}" class="bibliography-item @if (!$source->cover_url) no-cover @endif">
          @if ($source->cover_url)<img src="{{ $source->cover_url }}" alt="Cover of {{ str_replace('*', '', $source->short) }}" loading="lazy">@endif
          <p>{!! App\Support\Rich::html($source->full ?: $source->short) !!}</p>
        </li>
      @endforeach
    </ol>
  @endif
</div>
@endsection
