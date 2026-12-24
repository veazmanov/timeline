@extends('layouts.app')
@section('content')
<div class="narrow home">
  <h1>Timeline</h1>
  <p>Follow a person through their life on a map: where they lived, the letters they sent and received, what they published, and what the secondary literature says about each moment.</p>
  <form method="POST" action="{{ route('subjects.store') }}" class="start">
    @csrf
    <label class="field"><span>Whose life?</span>
      <input name="name" value="{{ old('name') }}" placeholder="e.g. Johannes Kepler" required maxlength="255" autofocus>
    </label>
    @error('name')<p class="err">{{ $message }}</p>@enderror
    <button>Start a timeline</button>
  </form>
  <p class="muted small">You get a private link. There are no accounts: anyone with the link can view and edit the timeline, so share it only with people you'd let edit.</p>

  <section>
    <h3>Public timelines</h3>
    <ul class="mine">
      @forelse ($publicTimelines as $timeline)
        <li><a href="{{ route('subjects.view', $timeline->view_code) }}">{{ $timeline->name }}</a></li>
      @empty
        <li class="muted small">No timelines have been made public yet.</li>
      @endforelse
    </ul>
  </section>

  <section id="mine" hidden>
    <h3>Timelines opened in this browser</h3>
    <ul class="mine"></ul>
    <p class="muted small">Only this browser remembers these. <button type="button" class="link" id="forget">Forget them</button></p>
  </section>
</div>
@endsection
@push('scripts')
<script>
try {
  const t = JSON.parse(localStorage.getItem('timelines') || '[]');
  const esc = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  if (t.length) {
    document.querySelector('#mine ul').innerHTML = t.map(x => `<li><a href="${esc(x.url)}">${esc(x.name)}</a></li>`).join('');
    document.getElementById('mine').hidden = false;
  }
  document.getElementById('forget').onclick = () => { localStorage.removeItem('timelines'); document.getElementById('mine').hidden = true; };
} catch (e) {}
</script>
@endpush
