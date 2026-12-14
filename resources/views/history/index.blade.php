@extends('layouts.app', ['title' => 'History · '.$subject->name])
@section('nav') @include('subjects._nav') @endsection
@section('content')
<div class="narrow">
  <h1>History</h1>
  <p class="muted">Every addition, edit and deletion of an entry, newest first, kept for six months. Undo puts it back as it was.
    Separately, the whole database is copied every night and the last two weeks are kept on the server.</p>
  @forelse ($days as $day => $changes)
    <h2 class="history-day">{{ \Illuminate\Support\Carbon::parse($day)->isToday() ? 'Today' : (\Illuminate\Support\Carbon::parse($day)->isYesterday() ? 'Yesterday' : \Illuminate\Support\Carbon::parse($day)->format('j F Y')) }}</h2>
    <ol class="history">
      @foreach ($changes as $c)
        <li @class(['t-'.$c->entry_type, 'undone' => $c->undone_at])>
          <span class="h-time">{{ $c->created_at->timezone('Europe/Amsterdam')->format('H:i') }}</span>
          <span class="h-what"><b>{{ $c->verb() }}</b> {{ $c->label }}
            @if ($c->action === 'updated' && $c->fields)<span class="muted"> — {{ collect($c->fields)->map(fn ($f) => str_replace(['_id', '_'], ['', ' '], $f))->join(', ') }}</span>@endif
            @if ($c->undone_at)<span class="muted"> · undone {{ $c->undone_at->timezone('Europe/Amsterdam')->format('H:i') }}</span>@endif
          </span>
          @if ($c->undoable())
            <form method="post" action="{{ route('history.undo', [$subject, $c]) }}">@csrf
              <button class="secondary">{{ in_array($c->action, ['deleted', 'removed'], true) ? 'Restore' : 'Undo' }}</button></form>
          @endif
        </li>
      @endforeach
    </ol>
  @empty
    <p>No changes yet.</p>
  @endforelse
</div>
@endsection
