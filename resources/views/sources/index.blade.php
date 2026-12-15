@extends('layouts.app', ['title' => 'References · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  <div class="reference-heading"><h1>References</h1><span class="modes" role="group" aria-label="Reference mode"><a href="{{ route('sources.bibliography.edit', $subject) }}">Bibliography</a><a href="{{ route('sources.index', $subject) }}" class="on">Edit</a></span></div>
  <p class="muted">Every work this timeline cites, kept once. Correct a short form or full citation here and it changes everywhere;
    each entry keeps its own page. Add a cover image URL where you have one, and use the arrows to arrange the Bibliography view. *Asterisks* make italics.</p>
  <div id="sources-list" data-order-url="{{ route('sources.order', $subject) }}">

  @forelse ($sources as $s)
    <div class="source-row" data-source-id="{{ $s->id }}">
    <form method="post" action="{{ route('sources.update', [$subject, $s]) }}" class="source-card" id="source-{{ $s->id }}">
      @csrf @method('put')
      @if ($s->cover_url)<img class="source-cover-thumb" src="{{ $s->cover_url }}" alt="Cover of {{ str_replace('*', '', $s->short) }}" loading="lazy">@endif
      <label class="field"><span>Short form</span><input name="short" value="{{ $s->short }}" required></label>
      <label class="field"><span>Full citation</span><textarea name="full" rows="2">{{ $s->full }}</textarea></label>
      <label class="field"><span>Cover image URL <span class="opt">optional</span></span><input type="url" name="cover_url" value="{{ old('cover_url', $s->cover_url) }}" placeholder="https://…"></label>
      <div class="source-foot">
        <span class="move source-move"><button type="button" data-source-move="-1" aria-label="Move reference up" title="Earlier in the bibliography">↑</button><button type="button" data-source-move="1" aria-label="Move reference down" title="Later in the bibliography">↓</button></span>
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
    </div>
  @empty
    <p>No references yet. They appear here once you cite one, or add one below.</p>
  @endforelse
  </div>

  <h2>Add a reference</h2>
  <form method="post" action="{{ route('sources.store', $subject) }}" class="source-card">
    @csrf
    <label class="field"><span>Short form</span><input name="short" required placeholder="Caspar, *Kepler*"></label>
    <label class="field"><span>Full citation <span class="opt">optional</span></span>
      <textarea name="full" rows="2" placeholder="Caspar, Max. *Kepler*. Translated by C. Doris Hellman. New York: Dover, 1993."></textarea></label>
    <label class="field"><span>Cover image URL <span class="opt">optional</span></span><input type="url" name="cover_url" value="{{ old('cover_url') }}" placeholder="https://…"></label>
    <button>Add</button>
  </form>
</div>
@endsection
@push('scripts')
<script>
const sourceList = document.getElementById('sources-list');
sourceList?.addEventListener('click', async event => {
  const button = event.target.closest('[data-source-move]');
  if (!button) return;
  const row = button.closest('[data-source-id]'), step = Number(button.dataset.sourceMove);
  if (step < 0 && row.previousElementSibling) sourceList.insertBefore(row, row.previousElementSibling);
  if (step > 0 && row.nextElementSibling) sourceList.insertBefore(row.nextElementSibling, row);
  const ids = [...sourceList.querySelectorAll('[data-source-id]')].map(item => Number(item.dataset.sourceId));
  const response = await fetch(sourceList.dataset.orderUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ ids }) });
  if (!response.ok) location.reload();
});
</script>
@endpush
