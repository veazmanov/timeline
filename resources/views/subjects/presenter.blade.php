@extends('layouts.app', ['title' => 'Presenter · '.$subject->name])
@section('body-class', 'presenter-view')
@section('content')
<div class="pv">
  <header class="pv-bar">
    <b>{{ $subject->name }}</b>
    <span id="pv-pos" class="muted"></span>
    <button id="pv-prev" class="secondary" aria-label="Previous">←</button>
    <button id="pv-next" aria-label="Next">→</button>
    <span class="pv-spacer"></span>
    <span id="pv-timer" class="pv-timer" title="Time since you started (T starts and pauses, R resets)">0:00</span>
    <button id="pv-start" class="secondary">Start</button>
    <button id="pv-reset" class="secondary">Reset</button>
    <span id="pv-clock" class="pv-clock"></span>
  </header>
  <p id="pv-alone" class="pv-alone" hidden>The presentation isn't open in this browser.
    <button type="button" id="pv-open">Open it</button> and move that window to the projector.</p>
  <div class="pv-main">
    <section class="pv-now">
      <h2 class="pv-label">On screen</h2>
      <div id="pv-now"></div>
      <div id="pv-read"></div>
    </section>
    <aside class="pv-side">
      <h2 class="pv-label">Next</h2>
      <div id="pv-next-card"></div>
      <h2 class="pv-label">All steps</h2>
      <ol id="pv-steps" class="pv-steps"></ol>
    </aside>
  </div>
</div>
<script type="application/json" id="tl-data">@json($data)</script>
@endsection
@push('scripts')
<script src="{{ asset('js/presenter.js') }}?v={{ filemtime(public_path('js/presenter.js')) }}"></script>
@endpush
