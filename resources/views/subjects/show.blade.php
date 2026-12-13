@extends('layouts.app', ['title' => $subject->name])
@section('body-class', 'full '.($editing ? 'editing' : 'presenting'))
@section('nav') @unless ($viewOnly ?? false) @include('subjects._nav') @endunless @endsection
@push('head')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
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
    @unless ($editing)
      {{-- Present: no side column; the place and dates sit discreetly on the map, quotes in a corner --}}
      <div id="caption" class="caption" aria-live="polite"></div>
      <div id="qbox" class="qbox" hidden></div>
    @endunless
    <div id="overlay" class="overlay" hidden aria-live="polite"></div></div>
  <aside id="card" aria-live="polite">
    <div id="when"></div>
    <h2 id="where"></h2>
    <div id="status"></div>
    <p id="modern" class="muted"></p>
    <p id="note"></p>
    <p id="source" class="src"></p>
    <div id="around"></div>
  </aside>
  <div id="controls">
    <div class="row1">
      <button id="prev" aria-label="Previous place">←</button>
      <button id="next" aria-label="Next place">→</button>
      <span id="pos" class="muted"></span>
      <button id="all" class="secondary" title="Zoom out to every place">Whole map</button>
      @if ($editing)
        <label class="qswitch" title="Show quotes from the secondary literature in Present mode, for everyone with the link">
          <input type="checkbox" id="quotes-on" @checked($subject->present_quotes ?? true) data-url="{{ route('subjects.present-quotes', $subject) }}"> Quotes in Present</label>
      @endif
      <div class="slidewrap">
        <input id="slider" type="range" step="any" aria-label="Date">
        <div id="sticks" class="sticks" aria-hidden="true"></div>
      </div>
      <button id="fs" class="secondary fold" title="Fullscreen (F)">⛶</button>
      <button id="fold" class="secondary fold" aria-expanded="true" title="Minimise the timeline">▾</button>
    </div>
    <div id="tracks"></div>
    <div id="ticks"></div>
  </div>
</div>
<script type="application/json" id="tl-data">@json($data)</script>
@endif
@endsection
@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/timeline.js') }}?v={{ filemtime(public_path('js/timeline.js')) }}"></script>
@endpush
