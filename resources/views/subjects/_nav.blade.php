@php($editMode = ! request()->routeIs('subjects.show'))
@if ($editMode)
  <a href="{{ route('subjects.map', $subject) }}" @class(['on' => request()->routeIs('subjects.map')])>Map</a>
  <a href="{{ route('subjects.entries', $subject) }}" @class(['on' => request()->routeIs('subjects.entries')])>Entries</a>
  <a href="{{ route('intro.edit', $subject) }}" @class(['on' => request()->routeIs('intro.*')])>Intro</a>
  <a href="{{ route('sources.index', $subject) }}" @class(['on' => request()->routeIs('sources.*')])>References</a>
  <a href="{{ route('places.index', $subject) }}" @class(['on' => request()->routeIs('places.*')])>Places</a>
  <a href="{{ route('people.index', $subject) }}" @class(['on' => request()->routeIs('people.*')])>People</a>
  <a href="{{ route('history.index', $subject) }}" @class(['on' => request()->routeIs('history.*')])>History</a>
  <a href="{{ route('subjects.edit', $subject) }}" @class(['on' => request()->routeIs('subjects.edit')])>Settings</a>
@endif
<span class="modes" role="group" aria-label="Mode">
  <a href="{{ route('subjects.show', $subject) }}" @class(['on' => ! $editMode])>Present</a>
  <a href="{{ route('subjects.entries', $subject) }}" @class(['on' => $editMode])>Edit</a>
</span>
