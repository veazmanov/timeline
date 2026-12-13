{{-- Several places with the same dates: names in a row, each note under its place, one source if shared, one line of edit links. --}}
<strong>{{ $g->pluck('place')->join(', ') }}</strong>@if ($g->first()->visit) <span class="muted">(visit)</span>@endif
@foreach ($g->filter(fn ($l) => $l->note) as $l)
  <p><span class="sc">{{ $l->place }}.</span> {!! App\Support\Rich::html($l->note) !!}</p>
@endforeach
@php($sources = $g->pluck('source')->filter()->map(fn ($s) => trim($s))->unique())
@foreach ($sources as $src)<p class="src">{!! App\Support\Rich::html($src) !!}</p>@endforeach
<p class="edits">Edit:
  @foreach ($g as $l)<a href="{{ route('entries.edit', [$subject, 'locations', $l->id]) }}">{{ $l->place }}</a>@if (! $loop->last) · @endif @endforeach
</p>
