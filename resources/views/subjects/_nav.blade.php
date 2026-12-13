<a href="{{ route('subjects.show', $subject) }}" @class(['on' => request()->routeIs('subjects.show')])>Map</a>
<a href="{{ route('subjects.entries', $subject) }}" @class(['on' => request()->routeIs('subjects.entries')])>Edit</a>
<a href="{{ route('subjects.edit', $subject) }}" @class(['on' => request()->routeIs('subjects.edit')])>Settings</a>
