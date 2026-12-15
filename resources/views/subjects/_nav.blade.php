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
@unless (request()->routeIs('sources.index', 'sources.bibliography.edit'))
  <span class="modes" role="group" aria-label="Mode">
    <a href="{{ route('subjects.view', $subject->view_code) }}" target="_blank" rel="noopener" aria-label="Present in a new tab">Present ↗</a>
    <a href="{{ route('subjects.entries', $subject) }}" @class(['on' => $editMode])>Edit</a>
  </span>
@endunless
