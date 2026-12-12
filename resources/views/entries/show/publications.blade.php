<strong><cite>{{ $e->title }}</cite></strong>
@if ($e->note)<p>{!! App\Support\Rich::html($e->note) !!}</p>@endif
@if ($e->url)<p class="src"><a href="{{ $e->url }}" rel="noopener">{{ $e->url }}</a></p>@endif
