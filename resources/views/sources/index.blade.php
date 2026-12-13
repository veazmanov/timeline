@extends('layouts.app', ['title' => 'References · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  <h1>References</h1>
  <p class="muted">Every work this timeline cites, kept once. Correct a short form or full citation here and it changes everywhere;
    each place, quote, letter or event keeps its own page. *Asterisks* make italics.</p>

  @forelse ($sources as $s)
    <form method="post" action="{{ route('sources.update', [$subject, $s]) }}" class="source-card" id="source-{{ $s->id }}">
      @csrf @method('put')
      <label class="field"><span>Short form</span><input name="short" value="{{ $s->short }}" required></label>
      <label class="field"><span>Full citation</span><textarea name="full" rows="2">{{ $s->full }}</textarea></label>
      <div class="source-foot">
        <span class="muted">Cited {{ $s->used }} {{ Str::plural('time', $s->used) }}</span>
        @if ($sources->count() > 1)
          <label class="merge">Merge into
            <select name="merge_into"><option value="">—</option>
              @foreach ($sources->where('id', '!=', $s->id) as $o)<option value="{{ $o->id }}">{{ str_replace('*', '', $o->short) }}</option>@endforeach
            </select></label>
        @endif
        <button>Save</button>
      </div>
    </form>
    @if (! $s->used)
      <form method="post" action="{{ route('sources.destroy', [$subject, $s]) }}" class="source-del">@csrf @method('delete')
        <button class="link">Delete “{{ str_replace('*', '', $s->short) }}” (not cited anywhere)</button></form>
    @endif
  @empty
    <p>No references yet. They appear here once you cite one, or add one below.</p>
  @endforelse

  <h2>Add a reference</h2>
  <form method="post" action="{{ route('sources.store', $subject) }}" class="source-card">
    @csrf
    <label class="field"><span>Short form</span><input name="short" required placeholder="Caspar, *Kepler*"></label>
    <label class="field"><span>Full citation <span class="opt">optional</span></span>
      <textarea name="full" rows="2" placeholder="Caspar, Max. *Kepler*. Translated by C. Doris Hellman. New York: Dover, 1993."></textarea></label>
    <button>Add</button>
  </form>
</div>
@endsection
