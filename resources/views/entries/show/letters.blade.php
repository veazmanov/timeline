<strong>{{ $e->summaryLine() }}</strong>@if ($e->correspondent_place) <span class="muted">· {{ $e->correspondent_place }}</span>@endif @if ($e->sent_from) <span class="muted">· sent from {{ $e->sent_from }}</span>@endif
@if ($e->publication)<p class="muted">About <cite>{{ $e->publication->short_title ?: $e->publication->title }}</cite>: opens inside that book in Present mode.</p>@endif
@if ($e->summary)<p>{!! App\Support\Rich::html($e->summary) !!}</p>@endif
@if ($e->body)<details class="letter-text"><summary>Text{{ $e->body_translation ? ' and translation' : '' }}</summary><div class="lt">{!! App\Support\Rich::html($e->body) !!}</div>@if ($e->body_translation)<div class="lt muted">{!! App\Support\Rich::html($e->body_translation) !!}</div>@endif</details>@endif
@include('entries.show._thumbs')
@if ($e->citation() || $e->url)<p class="src">{!! App\Support\Rich::html($e->citation()) !!} @if ($e->url)<a href="{{ $e->url }}" rel="noopener">link</a>@endif</p>@endif
