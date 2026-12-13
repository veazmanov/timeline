@extends('layouts.app', ['title' => $subject->name])
@section('body-class', 'full '.($editing ? 'editing' : 'presenting fs').(($slides ?? null) ? ' slides slides-'.$slides : ''))
@section('nav') @unless (($viewOnly ?? false) || ($slides ?? null)) @include('subjects._nav') @endunless @endsection
@push('head')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@if (($slides ?? null) === 'slides')<style>@page { size: 1600px 900px; margin: 0; }</style>@endif
@if (($slides ?? null) === 'script')<style>@page { size: A4; margin: 18mm 20mm; }</style>@endif
@endpush
@section('content')
<div class="tl-head">
  <h1>{{ $subject->name }} <span class="muted">{{ $subject->lifespan() }}</span></h1>
  @if ($editing && $subject->subtitle)<p class="muted">{{ $subject->subtitle }}</p>@endif
</div>
@if ($data['t0'] === null)
  <p class="narrow">Nothing on this timeline yet.
    @if ($editing)<a href="{{ route('entries.create', [$subject, 'locations']) }}">Add the first location</a>.@elseif (! ($viewOnly ?? false)) Switch to Edit to add places.@endif</p>
@else
<div id="tl">
  <div id="mapbox"><div id="map"></div>
      <div id="caption" class="caption" aria-live="polite"></div>
    <div id="overlay" class="overlay" hidden aria-live="polite"></div></div>
  <div id="controls">
    <div class="row1">
      <button id="prev" aria-label="Previous place">←</button>
      <button id="next" aria-label="Next place">→</button>
      <span id="pos" class="muted"></span>
      <button id="all" class="secondary" title="Zoom out to every place">Whole map</button>
      @if ($editing)<a id="add-letter" class="addbtn t-letters" href="{{ route('entries.create', [$subject, 'letters', 'from' => 'map']) }}" title="A new letter, dated in the year on the map">+ Letter</a>@endif
      @if ($editing)
        <label class="qswitch" title="Make each piece of secondary literature a step in Present mode, for everyone with the link">
          <input type="checkbox" id="quotes-on" @checked($subject->present_quotes ?? true) data-url="{{ route('subjects.present-quotes', $subject) }}"> Secondary lit in Present</label>
      @endif
      <div class="slidewrap"></div>
      @if (! $editing && ! ($viewOnly ?? false) && ! ($slides ?? null))
        {{-- in the bar rather than below it, so the page never scrolls; gone in the browser's own fullscreen --}}
        <span class="present-links"><a href="{{ route('subjects.entries', $subject) }}">Edit</a> ·
          <a href="{{ route('subjects.slides', $subject) }}" title="Every step as a 16:9 page, without the secondary lit">Slides PDF</a> ·
          <a href="{{ route('subjects.script', $subject) }}" title="The secondary lit to read out, under the slide each comes after">Reading script</a></span>
      @endif
      <button id="fs" class="secondary fold" title="Fullscreen (F)">⛶</button>
      <button id="fold" class="secondary fold" aria-expanded="true" title="Minimise the timeline">▾</button>
    </div>
    <div id="tracks"></div>
    <div id="ticks"></div>
  </div>
</div>
@if ($slides ?? null)
  <div id="slides-bar" class="slides-bar">
    <a href="{{ route('subjects.edit', $subject) }}">← Settings</a>
    <span id="slides-status">{{ $slides === 'script' ? 'Writing the script…' : 'Making slides…' }}</span>
    <button type="button" onclick="print()">Save as PDF</button>
    @if ($slides === 'script')<a href="{{ route('subjects.slides', $subject) }}">The slides</a> <a href="{{ route('subjects.secondary-lit', $subject) }}" download>As a .txt file</a>@else<a href="{{ route('subjects.script', $subject) }}">The reading script</a>@endif
    <small class="muted">In the print dialog: Save as PDF, margins None, background graphics on. Chrome gives the best result.</small>
  </div>
  <div id="slides"></div>
@endif
<script type="application/json" id="tl-data">@json($data)</script>
@endif
@endsection
@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/timeline.js') }}?v={{ filemtime(public_path('js/timeline.js')) }}"></script>
@endpush
