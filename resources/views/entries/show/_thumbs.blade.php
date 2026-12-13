@if ($e->images->isNotEmpty())
  <div class="thumbs" data-gallery>@foreach ($e->images as $img)<img src="{{ $img->url() }}" alt="{{ $img->caption }}" title="{{ $img->caption }}" data-zoom data-caption="{{ $img->caption }}" loading="lazy">@endforeach</div>
@endif
