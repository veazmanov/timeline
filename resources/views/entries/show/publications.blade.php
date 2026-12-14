<strong><cite>{{ $e->title }}</cite></strong>@if ($e->title_translated) <span class="muted">[{{ $e->title_translated }}]</span>@endif
@if ($e->note)<p>{!! App\Support\Rich::html($e->note) !!}</p>@endif
@include('entries.show._thumbs')
@php($extract = fn ($x) => '<blockquote class="extract-q">'.App\Support\Rich::html($x->text).($x->translation ? '<span class="muted"> — '.App\Support\Rich::html($x->translation).'</span>' : '').($x->locator ? ' <span class="src">'.e($x->locator).'</span>' : '').'</blockquote>')
@foreach ($e->extracts->whereNull('part_id') as $x){!! $extract($x) !!}@endforeach
@if ($e->parts->isNotEmpty())
  <ol class="toc">
    @foreach ($e->parts as $part)
      <li><span class="toc-h">{!! App\Support\Rich::html($part->heading) !!}</span>@if ($part->locator) <span class="src">{{ $part->locator }}</span>@endif
        @foreach ($e->extracts->where('part_id', $part->id) as $x){!! $extract($x) !!}@endforeach</li>
    @endforeach
  </ol>
@endif
@if ($e->url)<p class="src"><a href="{{ $e->url }}" rel="noopener">{{ $e->url }}</a></p>@endif
@if ($e->citation())<p class="src">{!! App\Support\Rich::html($e->citation()) !!}</p>@endif
