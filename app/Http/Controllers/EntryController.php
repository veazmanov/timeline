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

        return array_diff_key($request->validate($class::rules() + $photos), $photos);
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
            'letters' => ['correspondents' => $subject->letters()->reorder()->distinct()->orderBy('correspondent')->pluck('correspondent')],
            'quotes' => ['sources' => $subject->quotes()->reorder()->latest('id')->get(['source_short', 'source_full'])
                ->unique('source_short')->sortBy('source_short')->pluck('source_full', 'source_short')],
            'locations' => [
                'places' => $subject->locations()->reorder()->latest('id')->get(['place', 'lat', 'lon', 'modern'])
                    ->unique('place')->sortBy('place')->keyBy('place')->map->only(['lat', 'lon', 'modern']),
                'sources' => $subject->locations()->reorder()->whereNotNull('source')->distinct()->orderBy('source')->pluck('source'),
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
