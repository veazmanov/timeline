<?php

namespace App\Http\Controllers;

use App\Models\Entry;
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

        return $request->validate($class::rules());
    }

    public function create(Request $request, Subject $subject, string $type)
    {
        $class = $this->model($type);
        $entry = new $class;
        if ($type === 'locations') {
            $entry->fill(['label' => 'right', 'visit' => false]);
        }
        if ($type === 'letters') {
            $entry->fill(['direction' => 'sent']);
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
            ? route('subjects.show', $subject).'#'.number_format($entry->span()[0] + 0.001, 3, '.', '')
            : route('subjects.entries', $subject).'#'.$entry::type().'-'.$entry->id;

        return redirect()->to($url)->with('status', $status);
    }

    public function store(Request $request, Subject $subject, string $type)
    {
        $class = $this->model($type);
        $entry = new $class($this->input($request, $class));
        $entry->subject()->associate($subject)->save();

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

        return $this->done($request, $subject, $entry, 'Saved.');
    }

    public function destroy(Subject $subject, string $type, int $id)
    {
        $entry = $this->find($subject, $type, $id);
        $entry->delete();

        return redirect()->route('subjects.entries', $subject)->with('status', 'Deleted '.$entry::label().' ('.$entry->summaryLine().').');
    }
}
