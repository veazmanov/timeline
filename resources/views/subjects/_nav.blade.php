@php($editMode = ! request()->routeIs('subjects.show'))
@if ($editMode)
  <a href="{{ route('subjects.map', $subject) }}" @class(['on' => request()->routeIs('subjects.map')])>Map</a>
  <a href="{{ route('subjects.entries', $subject) }}" @class(['on' => request()->routeIs('subjects.entries')])>Edit Timeline</a>
  <a href="{{ route('sources.index', $subject) }}" @class(['on' => request()->routeIs('sources.*')])>References</a>
  <a href="{{ route('places.index', $subject) }}" @class(['on' => request()->routeIs('places.*')])>Places</a>
  <a href="{{ route('people.index', $subject) }}" @class(['on' => request()->routeIs('people.*')])>People</a>
  <a href="{{ route('history.index', $subject) }}" @class(['on' => request()->routeIs('history.*')])>History</a>
  <a href="{{ route('subjects.edit', $subject) }}" @class(['on' => request()->routeIs('subjects.edit')])>Settings</a>
@endif
<span class="modes" role="group" aria-label="Mode">
  @if (request()->routeIs('sources.index', 'sources.bibliography.edit'))
    <a href="{{ route('sources.bibliography.edit', $subject) }}" @class(['on' => request()->routeIs('sources.bibliography.edit')])>Bibliography</a>
    <a href="{{ route('sources.index', $subject) }}" @class(['on' => request()->routeIs('sources.index')])>Edit</a>
  @else
    <a href="{{ route('subjects.show', $subject) }}" @class(['on' => ! $editMode])>Present</a>
    <a href="{{ route('subjects.entries', $subject) }}" @class(['on' => $editMode])>Edit</a>
  @endif
</span>
