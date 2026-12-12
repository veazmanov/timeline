<blockquote>{!! App\Support\Rich::html($e->text) !!}</blockquote>
<p class="src" title="{{ $e->source_full }}">{{ $e->source_short }}</p>
@if ($e->note)<p class="muted">{!! App\Support\Rich::html($e->note) !!}</p>@endif
