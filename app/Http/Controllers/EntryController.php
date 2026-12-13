<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Image;
use App\Models\Subject;
use Illuminate\Http\Request;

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
        return $this->model($type)::where('subject_id', $subject->id)->findOrFail($id);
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
        $photos = method_exists($class, 'images') ? [
            'images' => ['prohibited'], // pictures are added by link only; uploads are switched off
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:1000'],
            'remove' => ['nullable', 'array'],
            'order' => ['nullable', 'array'],
            'title_page' => ['nullable', 'integer'],
            'image_links' => ['nullable', 'string', 'max:20000', function ($attribute, $value, $fail) {
                foreach (self::imageLinks($value) as [$url]) {
                    if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url)) {
                        $fail("\"{$url}\" isn't a web link (it should start with https://).");
                    }
                }
            }],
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
                'extracts.*.remove' => ['nullable', 'boolean'],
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

        return array_diff_key($data, $photos);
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

    /** Add pictures by link, update captions, remove ticked ones. (Earlier uploads live in storage/app/private/images.) */
    private function savePhotos(Request $request, Entry $entry): void
    {
        if (! method_exists($entry, 'images')) {
            return;
        }
        $mine = $entry->images()->get()->keyBy('id');
        foreach ((array) $request->input('remove', []) as $id) {
            $mine->get((int) $id)?->delete();
        }
        foreach ((array) $request->input('captions', []) as $id => $caption) {
            $mine->get((int) $id)?->update(['caption' => $caption]);
        }
        // The order they were put in on the form (the ← → buttons), new links after them.
        $position = 0;
        foreach (array_values((array) $request->input('order', [])) as $id) {
            $mine->get((int) $id)?->update(['position' => ++$position]);
        }
        $position = max($position, (int) $entry->images()->max('position'));
        foreach (self::imageLinks($request->input('image_links')) as [$url, $caption]) {
            $added[] = $entry->images()->create(['subject_id' => $entry->subject_id, 'link' => $url, 'caption' => $caption, 'position' => ++$position]);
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

    /** Extracts come as a list in the order shown on the form: blank or ticked "remove" ones go. */
    private function saveExtracts(Request $request, Entry $entry): void
    {
        if (! method_exists($entry, 'extracts') || ! $request->has('extracts')) {
            return;
        }
        $mine = $entry->extracts()->get()->keyBy('id');
        $position = 0;
        foreach (array_values((array) $request->input('extracts')) as $row) {
            $existing = isset($row['id']) ? $mine->get((int) $row['id']) : null;
            $text = trim((string) ($row['text'] ?? ''));
            if (! empty($row['remove']) || $text === '') {
                $existing?->delete();

                continue;
            }
            $fields = ['text' => $text, 'translation' => trim((string) ($row['translation'] ?? '')) ?: null,
                'locator' => trim((string) ($row['locator'] ?? '')) ?: null, 'position' => ++$position];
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
        // Prefill the year from the timeline ("add a letter in 1613").
        if ($y = $request->integer('year')) {
            $entry->fill($type === 'locations' ? ['start_year' => $y, 'end_year' => $y] : ['year' => $y]);
        }

        return view('entries.form', compact('subject', 'type', 'entry') + ['from' => $request->query('from'), 'suggest' => $this->suggestions($subject, $type)]);
    }

    /** What this timeline already has, so a form can suggest it instead of making you retype it. */
    private function suggestions(Subject $subject, string $type): array
    {
        return match ($type) {
            'letters' => [
                'correspondents' => $subject->letters()->reorder()->distinct()->orderBy('correspondent')->pluck('correspondent'),
                // where each correspondent last wrote from or to, and every place the timeline knows, with coordinates
                'whereabouts' => $subject->letters()->reorder()->whereNotNull('correspondent_place')->latest('id')
                    ->get(['correspondent', 'correspondent_place', 'correspondent_lat', 'correspondent_lon'])->unique('correspondent')
                    ->mapWithKeys(fn ($l) => [$l->correspondent => ['place' => $l->correspondent_place, 'lat' => $l->correspondent_lat, 'lon' => $l->correspondent_lon]]),
                'places' => $subject->locations()->reorder()->latest('id')->get(['place', 'lat', 'lon'])
                    ->concat($subject->letters()->reorder()->whereNotNull('correspondent_lat')->latest('id')->get(['correspondent_place as place', 'correspondent_lat as lat', 'correspondent_lon as lon']))
                    ->unique('place')->sortBy('place')->keyBy('place')->map(fn ($p) => ['lat' => (float) $p->lat, 'lon' => (float) $p->lon]),
                'publications' => $subject->publications()->get(['id', 'year', 'title', 'short_title']),
                // every place the timeline knows: its stays, and where letters went to or came from
                'sentFrom' => $subject->locations()->reorder()->pluck('place')
                    ->concat($subject->letters()->reorder()->whereNotNull('correspondent_place')->pluck('correspondent_place'))
                    ->concat($subject->letters()->reorder()->whereNotNull('sent_from')->pluck('sent_from'))
                    ->map(fn ($p) => trim($p))->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values(),
            ],
            'locations' => [
                'places' => $subject->locations()->reorder()->latest('id')->get(['place', 'lat', 'lon', 'modern'])
                    ->unique('place')->sortBy('place')->keyBy('place')->map->only(['lat', 'lon', 'modern']),
            ],
            default => [],
        };
    }

    /** Where to go after saving: back to the map at the entry's date if that's where you came from, else the Edit page. */
    private function done(Request $request, Subject $subject, Entry $entry, string $status)
    {
        $url = $request->input('from') === 'map'
            ? route('subjects.map', $subject).'#'.number_format($entry->span()[0] + 0.001, 3, '.', '')
            : route('subjects.entries', $subject).'#'.$entry::type().'-'.$entry->id;

        return redirect()->to($url)->with('status', $status);
    }

    public function store(Request $request, Subject $subject, string $type)
    {
        $class = $this->model($type);
        $entry = new $class($this->input($request, $class));
        $entry->subject()->associate($subject)->save();
        $this->savePhotos($request, $entry);
        $this->saveExtracts($request, $entry);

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
        $entry->update($this->input($request, $entry::class));
        $this->savePhotos($request, $entry);
        $this->saveExtracts($request, $entry);

        return $this->done($request, $subject, $entry, 'Saved.');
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

        return redirect()->route('subjects.entries', $subject)->with('status', 'Deleted '.$entry::label().' ('.$entry->summaryLine().').');
    }
}
