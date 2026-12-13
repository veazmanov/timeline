@if ($e->images->isNotEmpty())
  <div class="thumbs">@foreach ($e->images as $img)<a href="{{ $img->url() }}" target="_blank" rel="noopener"><img src="{{ $img->url() }}" alt="{{ $img->caption }}" title="{{ $img->caption }}" loading="lazy"></a>@endforeach</div>
@endif
