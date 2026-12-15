@if ($e->title)<strong>{{ $e->title }}</strong>@endif
@if ($e->recipient)<span class="muted"> · {{ $e->recipient }}</span>@endif
<p>{{ Str::limit(strip_tags($e->body), 220) }}</p>
<p class="src">{!! App\Support\Rich::html($e->citation()) !!}</p>
