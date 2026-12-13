<strong>{{ $e->summaryLine() }}</strong>
@if ($e->summary)<p>{!! App\Support\Rich::html($e->summary) !!}</p>@endif
@include('entries.show._thumbs')
@if ($e->reference || $e->url)<p class="src">{!! App\Support\Rich::html($e->reference) !!} @if ($e->url)<a href="{{ $e->url }}" rel="noopener">link</a>@endif</p>@endif
