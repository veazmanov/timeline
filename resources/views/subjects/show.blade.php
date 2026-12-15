@extends('layouts.app', ['title' => $subject->name])
@section('body-class', 'full '.($editing ? 'editing' : 'presenting fs').(($viewOnly ?? false) ? ' view-only' : ''))
@section('nav') @unless ($viewOnly ?? false) @include('subjects._nav') @endunless @endsection
@push('head')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush
@section('content')
@if ($data['t0'] === null)
  <p class="narrow">Nothing on this timeline yet.
    @if ($editing)<a href="{{ route('entries.create', [$subject, 'locations']) }}">Add the first location</a>.@elseif (! ($viewOnly ?? false)) Switch to Edit to add places.@endif</p>
@else
<div id="tl">
  <div id="mapbox"><div id="map"></div>
      <div class="map-corner">{{-- the place and dates, and under them the place's pictures --}}
        @unless ($editing)<div id="chapter" hidden aria-live="polite"></div>@endunless
        <div id="caption" class="caption" aria-live="polite"></div>
        <figure id="place-pics" class="place-pics" hidden></figure>
      </div>
    <div id="overlay" class="overlay" hidden aria-live="polite"></div></div>
  <div id="controls">
    <div class="row1">
      <button id="prev" aria-label="Previous place">←</button>
      <button id="next" aria-label="Next place">→</button>
      <span id="pos" class="muted"></span>
      @if ($editing)<label class="order-control">Letter order <select id="letter-order" aria-label="Letter order"><option value="events">Event order</option><option value="narrative">Narrative order</option></select></label><a id="add-letter" class="addbtn t-letters" href="{{ route('entries.create', [$subject, 'letters', 'from' => 'map']) }}" title="A new letter, dated in the year on the map">+ Letter</a>@endif
      <div class="slidewrap"></div>
      @if ($editing)
        <span class="present-links"><label class="qswitch" title="Secondary lit as steps, in this window only">
          <input type="checkbox" id="quotes-on"> Secondary lit</label></span>
      @elseif (! ($viewOnly ?? false))
        <span class="present-links"><a href="{{ route('subjects.entries', $subject) }}">Edit</a></span>
      @endif
      <button id="fs" class="secondary fold" title="Fullscreen (F)">⛶</button>
      <button id="fold" class="secondary fold" aria-expanded="true" title="Minimise the timeline">▾</button>
    </div>
    <div id="tracks"></div>
    <div id="ticks"></div>
    <div id="time-progress" class="time-progress" role="progressbar" aria-label="Progress through the timeline" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span></span><b id="progress-year" aria-hidden="true"></b></div>
  </div>
</div>
<script type="application/json" id="tl-data">@json($data)</script>
@endif
@endsection
@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/cards.js') }}?v={{ filemtime(public_path('js/cards.js')) }}"></script>
@foreach (['js/basemap.js', 'js/overlays.js', 'js/timeline.js'] as $file)
    <script src="{{ asset($file) }}?v={{ filemtime(public_path($file)) }}"></script>
@endforeach
@endpush
