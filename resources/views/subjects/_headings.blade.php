@foreach ($items as $chapter)
  @if ($chapter)
    <li class="chapter" id="chapter-{{ $chapter->id }}">
      <h2>{{ $chapter->title }}</h2>
      <a class="edit" href="{{ route('chapters.edit', [$subject, $chapter]) }}">edit</a>
    </li>
  @elseif ($loop->last)
    <li class="chapter-end"><hr></li>
  @endif
@endforeach
