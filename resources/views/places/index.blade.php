@extends('layouts.app', ['title' => 'Places · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  <h1>Places</h1>
  <p class="muted">Every place in this timeline, kept once. Correct a name or a position here and every stay and letter follows.
    Two spellings of one town? Merge them.</p>

  @forelse ($places as $p)
    <form method="post" action="{{ route('places.update', [$subject, $p]) }}" class="source-card" id="place-{{ $p->id }}">
      @csrf @method('put')
      <div class="place-row">
        <label class="field"><span>Name</span><input name="name" value="{{ $p->name }}" required></label>
        <label class="field"><span>Today</span><input name="modern" value="{{ $p->modern }}"></label>
        <label class="field num"><span>Latitude</span><input name="lat" type="number" step="any" value="{{ $p->lat }}"></label>
        <label class="field num"><span>Longitude</span><input name="lon" type="number" step="any" value="{{ $p->lon }}"></label>
      </div>
      <div class="source-foot">
        <span class="muted">Used {{ $p->used }} {{ Str::plural('time', $p->used) }}@unless ($p->located()) · <strong>no coordinates yet</strong>@endunless</span>
        @if ($places->count() > 1)
          <label class="merge">Merge into
            <select name="merge_into"><option value="">—</option>
              @foreach ($places->where('id', '!=', $p->id) as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
            </select></label>
        @endif
        <button>Save</button>
      </div>
    </form>
    @if (! $p->used)
      <form method="post" action="{{ route('places.destroy', [$subject, $p]) }}" class="source-del">@csrf @method('delete')
        <button class="link">Delete “{{ $p->name }}” (not used anywhere)</button></form>
    @endif
  @empty
    <p>No places yet. They appear here as you add stays and letters, or add one below.</p>
  @endforelse
  @error('lat')<p class="err">{{ $message }}</p>@enderror

  <h2>Add a place</h2>
  <form method="post" action="{{ route('places.store', $subject) }}" class="source-card">
    @csrf
    <div class="place-row">
      <label class="field"><span>Name</span><input name="name" required placeholder="Eferding"></label>
      <label class="field"><span>Today <span class="opt">optional</span></span><input name="modern" placeholder="Upper Austria"></label>
      <label class="field num"><span>Latitude</span><input name="lat" type="number" step="any"></label>
      <label class="field num"><span>Longitude</span><input name="lon" type="number" step="any"></label>
    </div>
    <button>Add</button>
  </form>
</div>
@endsection
