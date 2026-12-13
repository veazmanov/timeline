<a href="{{ route('subjects.show', $subject) }}" @class(['on' => request()->routeIs('subjects.show')])>Map</a>
<a href="{{ route('subjects.list', $subject) }}" @class(['on' => request()->routeIs('subjects.list')])>List</a>
<a href="{{ route('subjects.edit', $subject) }}" @class(['on' => request()->routeIs('subjects.edit')])>Settings</a>
