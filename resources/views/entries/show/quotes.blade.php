<blockquote>{!! App\Support\Rich::html($e->text) !!}</blockquote>
<p class="src" title="{{ str_replace('*', '', $e->source?->full) }}">{!! App\Support\Rich::html($e->citation()) !!}</p>
@if ($e->note)<p class="muted">{!! App\Support\Rich::html($e->note) !!}</p>@endif
