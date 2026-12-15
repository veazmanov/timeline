@if ($e->isWedding())<span aria-hidden="true">💍</span> @endif<strong>{{ $e->title }}</strong>@if ($e->place), {{ $e->place }}@endif @if ($e->elsewhere)<span class="muted">(elsewhere)</span>@endif
@if ($e->note)<p>{!! App\Support\Rich::html($e->note) !!}</p>@endif
@include('entries.show._thumbs')
@if ($e->citation())<p class="src">{!! App\Support\Rich::html($e->citation()) !!}</p>@endif
