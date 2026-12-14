<strong>{{ $e->place }}</strong>@if ($e->elsewhere) <span class="muted">(elsewhere)</span>@elseif ($e->visit) <span class="muted">(visit)</span>@endif
@if ($e->modern)<span class="muted"> · today {{ $e->modern }}</span>@endif
@if ($e->note)<p>{!! App\Support\Rich::html($e->note) !!}</p>@endif
@if ($e->citation())<p class="src">{!! App\Support\Rich::html($e->citation()) !!}</p>@endif
