<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\Entry;
use App\Models\Location;
use App\Models\Subject;
use App\Support\EntryContents;
use App\Support\EntryInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Create, edit and delete locations, letters, publications and quotes; {type} picks the model. */
class EntryController extends Controller
{
    public function __construct(
        private EntryInput $input,
        private EntryContents $contents,
    ) {}

    private function model(string $type): string
    {
        abort_unless(isset(Subject::TYPES[$type]), 404);

        return Subject::TYPES[$type];
    }

    private function find(Subject $subject, string $type, int $id): Entry
    {
        return $this->model($type)::withSuggestions()->where('subject_id', $subject->id)->findOrFail($id);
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
        if ($type === 'documents' && $request->integer('chapter_id')) {
            $entry->chapter_id = $request->integer('chapter_id');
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
            'documents' => ['chapters' => $subject->chapters()->get()],
            'publications' => ['sources' => $subject->sources()->get()],
            'locations' => ['places' => $subject->places()->get()],
            default => [],
        };
    }

    /** Where to go after saving: back to the map at the entry's date if that's where you came from, else the Edit page. */
    private function done(Request $request, Subject $subject, Entry $entry, string $status)
    {
        $url = match ($request->input('from')) {
            'map' => route('subjects.map', $subject).'#'.($entry instanceof Location && $entry->elsewhere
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
            $entry = new $class($this->input->validated($request, $class));
            $entry->subject()->associate($subject)->save();
            $this->contents->save($request, $entry);

            return $entry;
        });

        $nextFields = $entry instanceof \App\Models\ArchiveDocument && $entry->year === null
            ? ['chapter_id' => $entry->chapter_id]
            : ['year' => $entry->date()->year];
        return $request->boolean('another')
            ? redirect()->route('entries.create', [$subject, $type] + $nextFields + ['from' => $request->input('from')])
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
            $entry->update($this->input->validated($request, $entry::class));
            $this->contents->save($request, $entry);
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
                ->with('undo', ($c = Change::where('subject_id', $subject->id)->where('entry_type', $type)->where('entry_id', $entry->id)
                    ->where('action', 'deleted')->latest('id')->first()) ? route('history.undo', [$subject, $c]) : null);
    }
}
