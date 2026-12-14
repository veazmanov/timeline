<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\Entry;
use App\Models\Image;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Create, edit and delete locations, letters, publications and quotes; {type} picks the model. */
class EntryController extends Controller
{
    private function model(string $type): string
    {
        abort_unless(isset(Subject::TYPES[$type]), 404);

        return Subject::TYPES[$type];
    }

    private function find(Subject $subject, string $type, int $id): Entry
    {
        return $this->model($type)::withSuggestions()->where('subject_id', $subject->id)->findOrFail($id);
    }

    /** Checkboxes send nothing when unticked; blank strings become null. */
    private function input(Request $request, string $class): array
    {
        if ($class::type() === 'locations') {
            $request->merge(['visit' => $request->boolean('visit')]);
        }
        if ($class::hasPresentFlag()) {
            $request->merge(['present' => $request->boolean('present')]);
        }
        if (array_key_exists('circa', $class::fieldRules())) {
            $request->merge(['circa' => $request->boolean('circa')]);
        }
        if (array_key_exists('elsewhere', $class::fieldRules())) {
            $request->merge(['elsewhere' => $request->boolean('elsewhere')]);
        }
        $photos = method_exists($class, 'images') ? [
            'images' => ['prohibited'], // pictures are added by link only; uploads are switched off
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:1000'],
            'order' => ['nullable', 'array'],
            'title_page' => ['nullable', 'integer'],
            'image_links' => ['nullable', 'string', 'max:20000', function ($attribute, $value, $fail) {
                foreach (self::imageLinks($value) as [$url]) {
                    if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url)) {
                        $fail("\"{$url}\" isn't a web link (it should start with https://).");
                    }
                }
            }],
            // optional: a picture's source from the references, with its page or plate
            'image_sources' => ['nullable', 'array'],
            'image_sources.*' => ['nullable', 'integer'],
            'image_locators' => ['nullable', 'array'],
            'image_locators.*' => ['nullable', 'string', 'max:255'],
            'image_links_source' => ['nullable', 'string', 'max:20'],
            'image_links_source_short' => ['nullable', 'string', 'max:500'],
            'image_links_source_full' => ['nullable', 'string', 'max:2000'],
            'image_links_locator' => ['nullable', 'string', 'max:255'],
        ] : [];
        if ($class === \App\Models\Letter::class && filled($request->input('publication_id'))) {
            $photos['publication_id'] = ['integer', function ($attribute, $value, $fail) use ($request) {
                if (! $request->route('subject')->publications()->whereKey((int) $value)->exists()) {
                    $fail('Pick a publication from this timeline.');
                }
            }];
        }
        if (method_exists($class, 'source')) {
            $photos += [
                // an id from this timeline's list, "new" with a short form (and full citation), or nothing
                'source_id' => [$class::sourceRequired() ? 'required' : 'nullable', function ($attribute, $value, $fail) use ($request) {
                    if ($value === 'new') {
                        if (blank($request->input('source_short'))) {
                            $fail('Give the new reference a short form, e.g. Knobloch, Nova Stereometria.');
                        }
                    } elseif (! $request->route('subject')->sources()->whereKey((int) $value)->exists()) {
                        $fail('Pick a reference from the list.');
                    }
                }],
                'source_short' => ['nullable', 'string', 'max:255'],
                'source_full' => ['nullable', 'string', 'max:2000'],
            ];
            $request->merge(['source_id' => $request->input('source_id') === 'new' && blank($request->input('source_short')) && ! $class::sourceRequired()
                ? null : $request->input('source_id')]);
        }
        if (method_exists($class, 'extracts')) {
            $photos += [
                'extracts' => ['nullable', 'array', 'max:200'],
                'extracts.*.id' => ['nullable', 'integer'],
                'extracts.*.text' => ['nullable', 'string', 'max:20000'],
                'extracts.*.translation' => ['nullable', 'string', 'max:20000'],
                'extracts.*.locator' => ['nullable', 'string', 'max:255'],
                'extracts.*.part' => ['nullable', 'string', 'max:20'],
            ];
        }
        if (method_exists($class, 'parts')) {
            // a book's contents, or the things to show at a place: "id:5" for one already saved, "new:2" for one added on this form
            $photos += [
                'parts' => ['nullable', 'array', 'max:300'],
                'parts.*.key' => ['nullable', 'string', 'max:20'],
                'parts.*.heading' => ['nullable', 'string', 'max:500'],
                'parts.*.locator' => ['nullable', 'string', 'max:255'],
                'parts.*.caption' => ['nullable', 'string', 'max:1000'],
                'image_parts' => ['nullable', 'array'],
                'image_parts.*' => ['nullable', 'string', 'max:20'],
                'image_links_part' => ['nullable', 'string', 'max:20'],
            ];
        }

        $data = $request->validate(array_merge($class::rules(), ['source_locator' => ['nullable', 'string', 'max:255']], $photos));
        if (method_exists($class, 'source')) {
            $id = $data['source_id'] ?? null;
            $data['source_id'] = $id === 'new'
                ? \App\Models\Source::findOrAdd($request->route('subject'), $data['source_short'], $data['source_full'] ?? null)->id
                : ($id ? (int) $id : null);
            $data['source_locator'] = $data['source_id'] ? ($data['source_locator'] ?? null) : null;
            $photos = array_diff_key($photos, ['source_id' => 1]);
        }
        unset($photos['publication_id']); // keep it: it's a field of the letter

        $data = array_diff_key($data, $photos);

        return match ($class::type()) {
            'locations' => $this->placeOfStay($request, $data),
            'letters' => $this->peopleAndPlacesOfLetter($request, $data),
            default => $data,
        };
    }

    /** A place picked from the timeline's list (an id), or "new" / nothing with its name, coordinates and today's name. */
    private function pickPlace(Request $request, string $idField, string $nameField, ?string $latField = null, ?string $lonField = null, ?string $modernField = null): ?\App\Models\Place
    {
        $subject = $request->route('subject');
        $id = $request->input($idField);
        if (filled($id) && $id !== 'new') {
            $place = $subject->places()->whereKey((int) $id)->first();
            if (! $place) {
                throw \Illuminate\Validation\ValidationException::withMessages([$idField => 'Pick a place from the list.']);
            }

            return $place;
        }
        // "None" chosen in the list (for a letter's places): the hidden new-place fields don't count
        if ($id === '' && $request->has($idField) && $idField !== 'place_id') {
            return null;
        }
        $name = trim((string) $request->input($nameField));

        return $name === '' ? null : \App\Models\Place::findOrAdd($subject, $name,
            $latField ? $request->input($latField) : null, $lonField ? $request->input($lonField) : null,
            $modernField ? $request->input($modernField) : null);
    }

    /** A stay needs a place with coordinates; its copies of name and coordinates come from the place. */
    private function placeOfStay(Request $request, array $data): array
    {
        if (blank($request->input('place_id')) || $request->input('place_id') === 'new') {
            $request->validate(['place' => ['required'], 'lat' => ['required'], 'lon' => ['required']],
                ['place.required' => 'Pick a place, or give a new one its name.', 'lat.required' => 'A new place needs its latitude: click the map.', 'lon.required' => 'A new place needs its longitude: click the map.']);
        }
        $place = $this->pickPlace($request, 'place_id', 'place', 'lat', 'lon', 'modern');
        if (! $place->located()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['place_id' => "{$place->name} has no coordinates yet: add them on the Places page."]);
        }

        return ['place_id' => $place->id, 'place' => $place->name, 'modern' => $place->modern, 'lat' => $place->lat, 'lon' => $place->lon] + $data;
    }

    /** The correspondent from People (or a new one), where they were, and where the letter was sent from, from Places. */
    private function peopleAndPlacesOfLetter(Request $request, array $data): array
    {
        $subject = $request->route('subject');
        $pid = $request->input('person_id');
        if (filled($pid) && $pid !== 'new') {
            // picked from People
            $person = $subject->people()->whereKey((int) $pid)->first()
                ?? throw \Illuminate\Validation\ValidationException::withMessages(['person_id' => 'Pick someone from the list.']);
        } else {
            $request->validate(['correspondent' => ['required', 'string', 'max:255']], ['correspondent.required' => 'Pick the correspondent, or give a new one their name.']);
            $person = \App\Models\Person::findOrAdd($subject, $request->input('correspondent'));
        }
        $there = $this->pickPlace($request, 'correspondent_place_id', 'correspondent_place', 'correspondent_lat', 'correspondent_lon');
        $from = $this->pickPlace($request, 'sent_from_id', 'sent_from');

        return array_merge($data, [
            'person_id' => $person->id, 'correspondent' => $person->name,
            'correspondent_place_id' => $there?->id, 'correspondent_place' => $there?->name,
            'correspondent_lat' => $there?->lat, 'correspondent_lon' => $there?->lon,
            'sent_from_id' => $from?->id, 'sent_from' => $from?->name,
        ]);
    }

    /** "https://… optional caption" per line → [url, caption] pairs. */
    private static function imageLinks(?string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = preg_split('/\s+/', $line, 2);
            $out[] = [$parts[0], isset($parts[1]) ? trim($parts[1]) : null];
        }

        return $out;
    }

    /** Its parts, pictures and extracts, as far as this kind of entry has them. */
    private function saveContents(Request $request, Entry $entry): void
    {
        $parts = $this->saveParts($request, $entry);
        $this->savePhotos($request, $entry, $parts);
        $this->saveExtracts($request, $entry, $parts);
    }

    /**
     * A book's contents, in the order shown on the form: blank ones go (their extracts and pictures
     * stay, with the book as a whole). Returns each form key ("id:5", "new:2") with its part's id.
     */
    private function saveParts(Request $request, Entry $entry): array
    {
        if (! method_exists($entry, 'parts')) {
            return [];
        }
        if (! $request->has('parts')) { // contents not on this form: the parts there are stay as they are
            return $entry->parts()->pluck('id')->mapWithKeys(fn ($id) => ['id:'.$id => $id])->all();
        }
        $mine = $entry->parts()->get()->keyBy('id');
        $ids = [];
        $position = 0;
        foreach (array_values((array) $request->input('parts')) as $row) {
            $key = (string) ($row['key'] ?? '');
            $existing = str_starts_with($key, 'id:') ? $mine->get((int) substr($key, 3)) : null;
            $heading = trim((string) ($row['heading'] ?? ''));
            if ($heading === '') {
                $existing?->delete();

                continue;
            }
            $fields = ['heading' => $heading, 'locator' => trim((string) ($row['locator'] ?? '')) ?: null,
                'caption' => trim((string) ($row['caption'] ?? '')) ?: null, 'position' => ++$position];
            $part = $existing ? tap($existing)->update($fields) : $entry->parts()->create($fields);
            $ids[$key] = $part->id;
        }
        $entry->unsetRelation('parts');

        return $ids;
    }

    /** The part a form value ("id:5", "new:2", "") points to, if it still exists. */
    private static function partId(?string $key, array $parts): ?int
    {
        return $parts[(string) $key] ?? null;
    }

    /** Add pictures by link, and update the captions, sources and order of those there. (Earlier uploads live in storage/app/private/images.) */
    private function savePhotos(Request $request, Entry $entry, array $parts = []): void
    {
        if (! method_exists($entry, 'images')) {
            return;
        }
        $mine = $entry->images()->get()->keyBy('id');
        foreach ((array) $request->input('captions', []) as $id => $caption) {
            $mine->get((int) $id)?->update(['caption' => $caption]);
        }
        $refs = $entry->subject->sources()->pluck('id')->all(); // only this timeline's references
        foreach ((array) $request->input('image_sources', []) as $id => $source) {
            $mine->get((int) $id)?->update(['source_id' => in_array((int) $source, $refs, true) ? (int) $source : null,
                'source_locator' => trim((string) $request->input("image_locators.{$id}")) ?: null]);
        }
        if ($request->has('image_parts')) { // which part of the book each picture is from
            foreach ((array) $request->input('image_parts') as $id => $key) {
                $mine->get((int) $id)?->update(['part_id' => self::partId($key, $parts)]);
            }
        }
        // The order they were put in on the form (the ← → buttons), new links after them.
        $position = 0;
        foreach (array_values((array) $request->input('order', [])) as $id) {
            $mine->get((int) $id)?->update(['position' => ++$position]);
        }
        $position = max($position, (int) $entry->images()->max('position'));
        $links = self::imageLinks($request->input('image_links'));
        $source = null;
        if ($links) { // the source of the new pictures, if given: one of the references, or a new one
            $pick = $request->input('image_links_source');
            $full = $request->input('image_links_source_full');
            $short = $request->input('image_links_source_short') ?: mb_strimwidth((string) $full, 0, 250, '…'); // only a full citation: that names it
            $source = $pick === 'new'
                ? (filled($short) ? \App\Models\Source::findOrAdd($entry->subject, $short, $full)->id : null)
                : (in_array((int) $pick, $refs, true) ? (int) $pick : null);
        }
        foreach ($links as [$url, $caption]) {
            $added[] = $entry->images()->create(['subject_id' => $entry->subject_id, 'link' => $url, 'caption' => $caption, 'position' => ++$position,
                'part_id' => self::partId($request->input('image_links_part'), $parts),
                'source_id' => $source, 'source_locator' => trim((string) $request->input('image_links_locator')) ?: null]);
        }
        $this->saveTitlePage($request, $entry, $added ?? []);
    }

    /** A publication's title page: the one picked on the form, or else a picture just added with the caption "Title page". */
    private function saveTitlePage(Request $request, Entry $entry, array $added): void
    {
        if (! $entry instanceof \App\Models\Publication) {
            return;
        }
        if ($request->has('title_page')) {
            $id = $request->integer('title_page') ?: null;
            $entry->images()->update(['title_page' => false]);
            $id && $entry->images()->whereKey($id)->update(['title_page' => true]);
        }
        if (! $entry->images()->where('title_page', true)->exists()) {
            collect($added)->first(fn ($img) => preg_match('/^title[ -]?page$/i', trim((string) $img->caption)))?->update(['title_page' => true]);
        }
        $entry->unsetRelation('images');
    }

    /** Extracts come as a list in the order shown on the form: blank ones go. */
    private function saveExtracts(Request $request, Entry $entry, array $parts = []): void
    {
        if (! method_exists($entry, 'extracts') || ! $request->has('extracts')) {
            return;
        }
        $mine = $entry->extracts()->get()->keyBy('id');
        $position = 0;
        foreach (array_values((array) $request->input('extracts')) as $row) {
            $existing = isset($row['id']) ? $mine->get((int) $row['id']) : null;
            $text = trim((string) ($row['text'] ?? ''));
            if ($text === '') {
                $existing?->delete();

                continue;
            }
            $fields = ['text' => $text, 'translation' => trim((string) ($row['translation'] ?? '')) ?: null,
                'locator' => trim((string) ($row['locator'] ?? '')) ?: null, 'position' => ++$position,
                'part_id' => self::partId($row['part'] ?? null, $parts)];
            $existing ? $existing->update($fields) : $entry->extracts()->create($fields);
        }
    }

    public function create(Request $request, Subject $subject, string $type)
    {
        $class = $this->model($type);
        $entry = new $class;
        if ($type === 'locations') {
            $entry->fill(['label' => 'right', 'visit' => false]);
        }
        if ($type === 'letters') {
            $entry->fill(['direction' => 'sent', 'present' => false]); // hundreds of letters: choose the ones to show
        } elseif ($class::hasPresentFlag()) {
            $entry->fill(['present' => true]);
        }
        if ($type === 'events') { // "+ Wedding"; one of the two is usually the timeline's own person
            $entry->fill(['kind' => $request->query('kind') === 'wedding' ? 'wedding' : null, 'name_1' => $subject->name]);
        }
        // Prefill the year from the timeline ("add a letter in 1613").
        if ($type === 'letters' && ($p = $subject->people()->find($request->integer('person')))) {
            $entry->fill(['person_id' => $p->id]); // "+ letter" on the People page
        }
        // Prefill the date: from the map ("add a letter in 1613") or from between two entries on the Edit page.
        if ($y = $request->integer('year')) {
            $m = $request->integer('month') ?: null;
            $d = $m ? ($request->integer('day') ?: null) : null;
            if ($m && ($m > 12 || $m < 1)) {
                [$m, $d] = [null, null];
            }
            $entry->fill($type === 'locations'
                ? ['start_year' => $y, 'start_month' => $m, 'start_day' => $d, 'end_year' => $y]
                : ['year' => $y, 'month' => $m, 'day' => $d]);
        }

        return view('entries.form', compact('subject', 'type', 'entry') + ['from' => $request->query('from'), 'suggest' => $this->suggestions($subject, $type)]);
    }

    /** What this timeline already has, so a form can suggest it instead of making you retype it. */
    private function suggestions(Subject $subject, string $type): array
    {
        return match ($type) {
            'letters' => [
                'people' => $subject->people()->with('place')->get(),
                'places' => $subject->places()->get(),
                'publications' => $subject->publications()->get(['id', 'year', 'title', 'short_title']),
            ],
            'quotes' => [],
            'locations' => ['places' => $subject->places()->get()],
            default => [],
        };
    }

    /** Where to go after saving: back to the map at the entry's date if that's where you came from, else the Edit page. */
    private function done(Request $request, Subject $subject, Entry $entry, string $status)
    {
        $url = match ($request->input('from')) {
            'map' => route('subjects.map', $subject).'#'.($entry instanceof \App\Models\Location && $entry->elsewhere
                ? 'locations'.$entry->id : number_format($entry->span()[0] + 0.001, 3, '.', '')), // the date alone shows where the person was
            'present' => route('subjects.show', $subject).'#'.$entry::type().$entry->id, // Present opens at that step again
            default => route('subjects.entries', $subject).'#'.$entry::type().'-'.$entry->id,
        };

        return redirect()->to($url)->with('status', $status);
    }

    public function store(Request $request, Subject $subject, string $type)
    {
        $class = $this->model($type);
        $entry = DB::transaction(function () use ($request, $subject, $class) { // all of it or nothing
            $entry = new $class($this->input($request, $class));
            $entry->subject()->associate($subject)->save();
            $this->saveContents($request, $entry);

            return $entry;
        });

        return $request->boolean('another')
            ? redirect()->route('entries.create', [$subject, $type, 'year' => $entry->date()->year, 'from' => $request->input('from')])
                ->with('status', 'Added '.$class::label().'. Add another:')
            : $this->done($request, $subject, $entry, 'Added '.$class::label().'.');
    }

    public function edit(Request $request, Subject $subject, string $type, int $id)
    {
        $entry = $this->find($subject, $type, $id);

        return view('entries.form', compact('subject', 'type', 'entry') + ['from' => $request->query('from'), 'suggest' => $this->suggestions($subject, $type)]);
    }

    public function update(Request $request, Subject $subject, string $type, int $id)
    {
        $entry = $this->find($subject, $type, $id);
        Change::tracking($entry, function () use ($request, $entry) {
            $entry->update($this->input($request, $entry::class));
            $this->saveContents($request, $entry);
        });

        return $this->done($request, $subject, $entry, 'Saved.');
    }

    /** Remove on the edit form: one part, extract or picture goes there and then, without saving the rest of the form. */
    public function remove(Subject $subject, string $type, int $id, string $kind, int $item)
    {
        $entry = $this->find($subject, $type, $id);
        abort_unless(method_exists($entry, $kind), 404);
        $change = Change::remove($entry->{$kind}()->findOrFail($item), $kind, $subject, $entry);

        return response()->json(['undo' => route('history.undo', [$subject, $change])]);
    }

    /** The quick "in the presentation" tick box on the Entries page. */
    public function togglePresent(Request $request, Subject $subject, string $type, int $id)
    {
        $entry = $this->find($subject, $type, $id);
        abort_unless($entry::hasPresentFlag(), 404);
        $entry->update(['present' => $request->boolean('on')]);

        return response()->json(['present' => $entry->present]);
    }

    public function destroy(Subject $subject, string $type, int $id)
    {
        $entry = $this->find($subject, $type, $id);
        $entry->delete();

        return $entry->suggested
            ? redirect()->to(route('subjects.entries', $subject).'#suggestions')->with('status', 'Rejected: '.$entry->summaryLine().'.')
            : redirect()->route('subjects.entries', $subject)->with('status', 'Deleted '.$entry::label().' ('.$entry->summaryLine().').')
                ->with('undo', ($c = \App\Models\Change::where('subject_id', $subject->id)->where('entry_type', $type)->where('entry_id', $entry->id)
                    ->where('action', 'deleted')->latest('id')->first()) ? route('history.undo', [$subject, $c]) : null);
    }
}
