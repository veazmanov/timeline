<strong><cite>{{ $e->title }}</cite></strong>@if ($e->title_translated) <span class="muted">[{{ $e->title_translated }}]</span>@endif
@if ($e->note)<p>{!! App\Support\Rich::html($e->note) !!}</p>@endif
@include('entries.show._thumbs')
@if ($e->url)<p class="src"><a href="{{ $e->url }}" rel="noopener">{{ $e->url }}</a></p>@endif
