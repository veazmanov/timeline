<strong>{{ $e->title }}</strong>
@if ($e->note)<p>{!! App\Support\Rich::html($e->note) !!}</p>@endif
@include('entries.show._thumbs')
