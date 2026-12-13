<strong><cite>{{ $e->title }}</cite></strong>@if ($e->title_translated) <span class="muted">[{{ $e->title_translated }}]</span>@endif
@if ($e->note)<p>{!! App\Support\Rich::html($e->note) !!}</p>@endif
@include('entries.show._thumbs')
@foreach ($e->extracts as $x)
  <blockquote class="extract-q">{!! App\Support\Rich::html($x->text) !!}@if ($x->translation)<span class="muted"> — {!! App\Support\Rich::html($x->translation) !!}</span>@endif @if ($x->locator)<span class="src">{{ $x->locator }}</span>@endif</blockquote>
@endforeach
@if ($e->url)<p class="src"><a href="{{ $e->url }}" rel="noopener">{{ $e->url }}</a></p>@endif
@if ($e->citation())<p class="src">{!! App\Support\Rich::html($e->citation()) !!}</p>@endif
