@extends('layouts.app', ['title' => 'Edit · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow wide">
  @if ($subject->description)<p>{{ $subject->description }}</p>@endif

  <div class="adders">
    <form method="get" class="letter-order-form"><label class="order-control">Letter order
      <select id="letter-order" name="letterOrder" aria-label="Letter order"><option value="narrative" @selected($letterOrder === 'narrative')>Narrative order</option><option value="events" @selected($letterOrder === 'events')>Event order</option></select>
    </label></form>
    <a class="addbtn t-chapters" href="{{ route('chapters.create', $subject) }}">+ Chapter</a>
    @foreach (App\Models\Subject::TYPES as $type => $class)
      <a class="addbtn t-{{ $type }}" href="{{ route('entries.create', [$subject, $type]) }}">+ {{ ucfirst($class::label()) }}</a>
      @if ($type === 'events')<a class="addbtn t-events" href="{{ route('entries.create', [$subject, 'events', 'kind' => 'wedding']) }}">+ Wedding</a>@endif
    @endforeach
  </div>

  <p class="filters" data-filters>Show:
    @foreach (App\Models\Subject::TYPES as $type => $class)
      <label class="tag t-{{ $type }}"><input type="checkbox" value="{{ $type }}" checked> {{ $class::pluralLabel() }}</label>
    @endforeach
  </p>

  @if ($suggestions->isNotEmpty())
    <section class="suggestions" id="suggestions">
      <h2>Suggestions <span class="muted">{{ $suggestions->count() }}</span></h2>
      <p class="muted">Prepared for you to check. They stay off the map and out of Present until you confirm them; rejecting deletes them.</p>
      <ol class="entries">
        @foreach ($suggestions as $e)
          <li class="entry t-{{ $e::type() }}" id="{{ $e::type() }}-{{ $e->id }}">
            <div class="when">{{ $e->dateLabel() }}</div>
            <div class="what">
              <span class="kind">{{ $e::label() }}</span>
              @include('entries.show.'.$e::type(), ['e' => $e])
              @if ($e->caption)<p class="cap" title="Caption, shown in Present mode">“{{ $e->caption }}”</p>@endif
              <div class="sugg-actions">
                <form method="post" action="{{ route('entries.confirm', [$subject, $e::type(), $e->id]) }}">@csrf <button>Confirm</button></form>
                <a class="edit" href="{{ route('entries.edit', [$subject, $e::type(), $e->id]) }}">edit first</a>
                <form method="post" action="{{ route('entries.destroy', [$subject, $e::type(), $e->id]) }}">@csrf @method('delete') <button class="secondary">Reject</button></form>
              </div>
            </div>
          </li>
        @endforeach
      </ol>
      @if ($suggestions->count() > 1)
        <form method="post" action="{{ route('suggestions.all', $subject) }}" class="sugg-all">@csrf
          <button name="do" value="confirm">Confirm all {{ $suggestions->count() }}</button>
          <button name="do" value="reject" class="secondary" onclick="return confirm('Reject all {{ $suggestions->count() }} suggestions?')">Reject all</button>
        </form>
      @endif
    </section>
  @endif
  {{-- ⠿ drags an entry up or down, within its own date: "1600" can go after "1 Aug 1600", but "1 Aug 1600" stays in
       August. Only entries whose dates overlap another's get one. The order is the order in Present; dates never change. --}}
  @php($spans = $groups->map(fn ($g) => $g->first()->span()))
  @php($movable = $spans->map(fn ($s, $i) => $spans->contains(fn ($t, $j) => $j !== $i && $t[0] < $s[1] && $s[0] < $t[1])))
  <ol class="entries with-gaps" data-order-url="{{ route('subjects.order', $subject) }}">
  @php($year = null)
  @foreach ($groups as $g)
    @if (isset($headings[$loop->index]))
      @include('subjects._headings', ['items' => $headings[$loop->index]])
      @php($year = null)
    @endif
    @php($e = $g->first())
    @php($entryOrderDate = $narrativeOrder && $e instanceof App\Models\Letter ? $e->displayDate()->start() : $e->span()[0])
    @php($y = (int) floor($entryOrderDate))
    @if ($y !== $year)
      <li class="year" data-year>{{ $y }}</li>
      @php($year = $y)
    @endif
    @php($tied = $narrativeOrder ? false : $movable[$loop->index])
    <li @class(['entry', 't-'.$e::type(), 'out' => $e::hasPresentFlag() && ! $e->present, 'tied' => $tied]) id="{{ $e::type() }}-{{ $e->id }}" data-type="{{ $e::type() }}"
      data-span="{{ $spans[$loop->index][0] }} {{ $spans[$loop->index][1] }}" data-items="{{ $g->map(fn ($x) => $x::type().':'.$x->id)->join(',') }}">
      <div class="when">@if ($tied)<span class="grip" draggable="true" title="Drag to move it among the entries its date allows">⠿</span>@endif{{ $e->dateLabel() }}@if ($narrativeOrder && $e instanceof App\Models\Letter && $e->displayDate()->iso() !== $e->date()->iso()) <small class="appearance-date">shown {{ $e->displayDate()->label() }}</small>@endif</div>
      <div class="what">
        {{-- anchors for the other places in a group, so links to them land here --}}
        @foreach ($g->skip(1) as $other)<span id="{{ $other::type() }}-{{ $other->id }}"></span>@endforeach
        <span class="kind">{{ $e::label() }}</span>
        @if ($g->count() > 1)
          @include('entries.show.location-group', ['g' => $g])
        @else
          @include('entries.show.'.$e::type(), ['e' => $e])
          @if ($e->caption)<p class="cap" title="Caption, shown in Present mode">“{{ $e->caption }}”</p>@endif
          <a class="edit" href="{{ route('entries.edit', [$subject, $e::type(), $e->id]) }}">edit</a>
          @if ($e::hasPresentFlag())
            <label class="ptoggle"><input type="checkbox" data-url="{{ route('entries.present', [$subject, $e::type(), $e->id]) }}" @checked($e->present)> in the presentation</label>
          @endif
        @endif
      </div>
    </li>
    {{-- hover between two entries to add one there, dated like the one above --}}
    @php($d = $e instanceof App\Models\Location ? $e->startDate() : $e->date())
    @php($at = ['year' => $d->year, 'month' => $d->month, 'day' => $d->day])
    <li class="gap" tabindex="-1"><span>Add here:</span>
      @foreach (['letters' => 'letter', 'quotes' => 'secondary lit', 'events' => 'event', 'publications' => 'book', 'locations' => 'place'] as $type => $label)
        <a class="t-{{ $type }}" href="{{ route('entries.create', [$subject, $type] + array_filter($at)) }}">+ {{ $label }}</a>
      @endforeach
    </li>
  @endforeach
  @include('subjects._headings', ['items' => $headings[$groups->count()] ?? []])
  </ol>
  @if ($groups->isEmpty() && ! $headings)<p>Nothing here yet.</p>@endif
</div>
@endsection
@push('scripts')
<script>
const letterOrderSelect = document.getElementById('letter-order');
letterOrderSelect?.addEventListener('change', () => {
  try { localStorage.setItem('timeline-letter-order', letterOrderSelect.value); } catch (e) {}
  letterOrderSelect.form?.requestSubmit();
});
// The quick "in the presentation" tick box saves straight away.
document.addEventListener('change', e => { // (on the document: the suggestions list is an .entries too)
  const box = e.target.closest('.ptoggle input'); if (!box) return;
  fetch(box.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
    'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ on: box.checked }) })
    .then(r => { if (!r.ok) throw r; box.closest('li').classList.toggle('out', !box.checked); })
    .catch(() => { box.checked = !box.checked; });
});

// Drag ⠿ to move an entry among those its date overlaps; the new order is saved straight away (and is Present's order).
(() => {
  const list = document.querySelector('[data-order-url]'); if (!list) return;
  let dragged = null;
  const span = li => li.dataset.span.split(' ').map(Number);
  const overlap = (x, y) => { const [a, b] = span(x), [c, d] = span(y); return a < d && c < b; };
  const gapOf = li => li.nextElementSibling?.classList.contains('gap') ? li.nextElementSibling : null;
  list.addEventListener('dragstart', e => {
    const grip = e.target.closest?.('.grip'); if (!grip) return;
    dragged = grip.closest('li.entry');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', dragged.id);
    e.dataTransfer.setDragImage(dragged, 20, 20);
    setTimeout(() => dragged.classList.add('dragging'));
  });
  list.addEventListener('dragover', e => {
    if (!dragged) return;
    const over = e.target.closest('li.entry');
    if (!over || over === dragged || !overlap(over, dragged)) return;
    e.preventDefault();
    const r = over.getBoundingClientRect(), after = e.clientY > r.top + r.height / 2;
    const gap = gapOf(dragged);
    if (after) (gapOf(over) || over).after(dragged); else over.before(dragged);
    if (gap) dragged.after(gap);
  });
  list.addEventListener('drop', e => { if (dragged) e.preventDefault(); });
  list.addEventListener('dragend', () => {
    if (!dragged) return;
    const li = dragged; dragged = null; li.classList.remove('dragging');
    // everything its date overlaps, top to bottom, as the server needs it to work out the new order
    const items = [...list.querySelectorAll('li.entry')].filter(x => x === li || overlap(x, li)).map(x => x.dataset.items);
    fetch(list.dataset.orderUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
      'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ items }) })
      .then(async r => { if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message || 'That move didn’t work.');
        if (list.querySelector('.chapter')) return location.reload();
        li.classList.add('moved'); setTimeout(() => li.classList.remove('moved'), 900); })
      .catch(err => { alert(err.message); location.reload(); });
  });
})();

// Filter the list by type, and hide year headings with nothing left under them.
document.querySelector('[data-filters]').addEventListener('change', () => {
  const on = new Set([...document.querySelectorAll('[data-filters] input:checked')].map(i => i.value));
  let head = null, any = false;
  const close = () => { if (head) head.hidden = !any; };
  for (const li of document.querySelectorAll('.entries > li')) {
    if (li.hasAttribute('data-year')) { close(); head = li; any = false; continue; }
    if (!li.classList.contains('entry')) continue;
    li.hidden = !on.has(li.dataset.type); any ||= !li.hidden;
  }
  close();
});
</script>
@endpush
