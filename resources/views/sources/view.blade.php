@extends('layouts.app', ['title' => 'Reference · '.$subject->name])
@section('nav')
  <a href="{{ route('subjects.view', $subject->view_code) }}">Timeline</a>
  <a href="{{ route('sources.bibliography', $subject->view_code) }}">Bibliography</a>
@endsection
@section('content')
<div class="narrow bibliography bibliography-detail">
  <h1>Source for this extract</h1>
  <article class="bibliography-item @if (!$source->cover_url) no-cover @endif" id="source-{{ $source->id }}">
    @if ($source->cover_url)<img src="{{ $source->cover_url }}" alt="Cover of {{ str_replace('*', '', $source->short) }}">@endif
    <p class="bibliography-locator">{!! App\Support\Rich::html($source->cite($locator)) !!}</p>
    @if ($source->full)<p class="bibliography-full">{!! App\Support\Rich::html($source->full) !!}</p>@endif
  </article>
  <p><a href="{{ route('sources.bibliography', $subject->view_code) }}">View the full Bibliography</a></p>
</div>
@endsection
