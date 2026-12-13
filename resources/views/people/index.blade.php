@extends('layouts.app', ['title' => 'People · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  <h1>People</h1>
  <p class="muted">Everyone {{ $subject->name }} wrote to or heard from, kept once, with where they usually were: a letter that gives no place
    of its own uses that one. Two spellings of one person? Merge them.</p>

  @forelse ($people as $p)
    <form method="post" action="{{ route('people.update', [$subject, $p]) }}" class="source-card" id="person-{{ $p->id }}">
      @csrf @method('put')
      <div class="place-row">
        <label class="field"><span>Name</span><input name="name" value="{{ $p->name }}" required></label>
        <label class="field"><span>Usually at</span>
          <select name="place_id"><option value="">—</option>
            @foreach ($places as $pl)<option value="{{ $pl->id }}" @selected($p->place_id === $pl->id)>{{ $pl->name }}</option>@endforeach
          </select></label>
      </div>
      <label class="field"><span>Note <span class="opt">private</span></span><textarea name="note" rows="2">{{ $p->note }}</textarea></label>
      <div class="source-foot">
        <span class="muted">{{ $p->used }} {{ Str::plural('letter', $p->used) }} · <a href="{{ route('entries.create', [$subject, 'letters', 'person' => $p->id]) }}">+ letter</a></span>
        @if ($people->count() > 1)
          <label class="merge">Merge into
            <select name="merge_into"><option value="">—</option>
              @foreach ($people->where('id', '!=', $p->id) as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
            </select></label>
        @endif
        <button>Save</button>
      </div>
    </form>
    @if (! $p->used)
      <form method="post" action="{{ route('people.destroy', [$subject, $p]) }}" class="source-del">@csrf @method('delete')
        <button class="link">Delete “{{ $p->name }}” (no letters)</button></form>
    @endif
  @empty
    <p>No one yet. People appear here as you add letters, or add someone below.</p>
  @endforelse

  <h2>Add a person</h2>
  <form method="post" action="{{ route('people.store', $subject) }}" class="source-card">
    @csrf
    <div class="place-row">
      <label class="field"><span>Name</span><input name="name" required placeholder="Matthias Bernegger"></label>
      <label class="field"><span>Usually at <span class="opt">optional</span></span>
        <select name="place_id"><option value="">—</option>@foreach ($places as $pl)<option value="{{ $pl->id }}">{{ $pl->name }}</option>@endforeach</select></label>
    </div>
    <button>Add</button>
  </form>
</div>
@endsection
