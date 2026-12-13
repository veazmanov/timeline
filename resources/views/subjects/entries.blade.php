@extends('layouts.app', ['title' => 'Edit · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow wide">
  <h1>{{ $subject->name }} <span class="muted">{{ $subject->lifespan() }}</span></h1>
  @if ($subject->subtitle)<p class="muted">{{ $subject->subtitle }}</p>@endif
  @if ($subject->description)<p>{{ $subject->description }}</p>@endif

  <div class="adders">
    @foreach (App\Models\Subject::TYPES as $type => $class)
      <a class="addbtn t-{{ $type }}" href="{{ route('entries.create', [$subject, $type]) }}">+ {{ ucfirst($class::label()) }}</a>
    @endforeach
  </div>

  <p class="filters" data-filters>Show:
    @foreach (App\Models\Subject::TYPES as $type => $class)
      <label class="tag t-{{ $type }}"><input type="checkbox" value="{{ $type }}" checked> {{ Str::plural($class::label()) }}</label>
    @endforeach
  </p>

  <ol class="entries">
  @php($year = null)
  @foreach ($groups as $g)
    @php($e = $g->first())
    @php($y = (int) floor($e->span()[0]))
    @if ($y !== $year)
      <li class="year" data-year>{{ $y }}</li>
      @php($year = $y)
    @endif
    <li @class(['entry', 't-'.$e::type(), 'out' => $e::hasPresentFlag() && ! $e->present]) id="{{ $e::type() }}-{{ $e->id }}" data-type="{{ $e::type() }}">
      <div class="when">{{ $e->dateLabel() }}</div>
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
  @endforeach
  </ol>
  @if ($groups->isEmpty())<p>Nothing here yet.</p>@endif
</div>
@endsection
@push('scripts')
<script>
// The quick "in the presentation" tick box saves straight away.
document.querySelector('.entries').addEventListener('change', e => {
  const box = e.target.closest('.ptoggle input'); if (!box) return;
  fetch(box.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
    'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ on: box.checked }) })
    .then(r => { if (!r.ok) throw r; box.closest('li').classList.toggle('out', !box.checked); })
    .catch(() => { box.checked = !box.checked; });
});

// Filter the list by type, and hide year headings with nothing left under them.
document.querySelector('[data-filters]').addEventListener('change', () => {
  const on = new Set([...document.querySelectorAll('[data-filters] input:checked')].map(i => i.value));
  let head = null, any = false;
  const close = () => { if (head) head.hidden = !any; };
  for (const li of document.querySelectorAll('.entries > li')) {
    if (li.hasAttribute('data-year')) { close(); head = li; any = false; continue; }
    li.hidden = !on.has(li.dataset.type); any ||= !li.hidden;
  }
  close();
});
</script>
@endpush
