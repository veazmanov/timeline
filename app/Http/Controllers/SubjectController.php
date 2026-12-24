<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index()
    {
        return view('home', [
            'publicTimelines' => Subject::where('is_public', true)->orderBy('name')->get(['name', 'view_code']),
        ]);
    }

    /** Start a timeline and go to its private link. */
    public function store(Request $request)
    {
        $subject = Subject::start($request->validate(['name' => ['required', 'string', 'max:255']]));

        return redirect()->route('subjects.entries', $subject)->with('status',
            'Your timeline is ready, in Edit mode. Switch to Present to show it. Its link is the only way back to it, so bookmark this page. Anyone with the link can view and edit it.');
    }

    /** Present mode: the map and timeline, stripped back, with no notes and no edit links. */
    public function show(Subject $subject)
    {
        return $this->map($subject, editing: false);
    }

    /** The view-only link: Present mode, with no way to edit and nothing that reveals the edit link. */
    public function view(Subject $subject)
    {
        \App\Models\Image::$viaViewLink = true;
        try {
            return $this->map($subject, editing: false, viewOnly: true)->render();
        } finally {
            \App\Models\Image::$viaViewLink = false;
        }
    }

    /** Edit mode: the same map with notes, sources, and edit and add links. */
    public function mapEdit(Subject $subject)
    {
        return $this->map($subject, editing: true);
    }

    /**
     * The map page, in one of three ways: Edit (the Edit map), Present on the edit link, or Present on the view-only link.
     * URL templates for the page's links have a 0 for the entry's id and 9999 for the year, swapped in by timeline.js.
     */
    private function map(Subject $subject, bool $editing, bool $viewOnly = false)
    {
        $from = $editing ? 'map' : 'present'; // where saving an entry comes back to
        $types = collect(Subject::TYPES)->keys();
        $data = $subject->toTimeline() + [
            'editing' => $editing,
            // edit links: on the Edit map's cards, and Present's edit button (E); none on the view-only link
            'editUrls' => $viewOnly ? null : $types->mapWithKeys(fn ($t) => [$t => route('entries.edit', [$subject, $t, 0, 'from' => $from])]),
            // Edit map only: "+ Letter" in the year in view, and the in-the-presentation switch on secondary lit
            'createUrls' => $editing ? $types->mapWithKeys(fn ($t) => [$t => route('entries.create', [$subject, $t, 'year' => 9999, 'from' => 'map'])]) : null,
            'presentUrl' => $editing ? route('entries.present', [$subject, 'quotes', 0]) : null,
        ];

        return view('subjects.show', compact('subject', 'data', 'editing', 'viewOnly'));
    }

    /** Everything in date order, as a readable page. */
    public function list(Subject $subject)
    {
        $letterOrder = request()->query('letterOrder') === 'events' ? 'events' : 'narrative';
        $narrativeOrder = $letterOrder === 'narrative';
        $groups = $subject->listing($narrativeOrder);
        $headings = \App\Models\Chapter::headings($subject->chapters, $groups, $narrativeOrder);

        return view('subjects.entries', compact('subject', 'groups', 'headings', 'letterOrder', 'narrativeOrder') + ['suggestions' => $subject->suggestions()]);
    }

    /** Just the secondary lit, in date order, as a .txt file: each passage with its date and citation, then the works cited. */
    public function secondaryLit(Subject $subject)
    {
        $quotes = $subject->quotes()->with('source')->chronological()->get();
        $out = [$subject->name.': secondary literature', str_repeat('=', mb_strlen($subject->name) + 23), ''];
        foreach ($quotes as $q) {
            $out[] = $q->dateLabel();
            $out[] = trim($q->text);
            if ($cite = $q->citation()) {
                $out[] = '— '.$cite;
            }
            if (filled($q->note)) {
                $out[] = 'Note: '.trim($q->note);
            }
            $out[] = '';
        }
        $works = $quotes->pluck('source')->filter()->unique('id')->sortBy('short');
        if ($works->isNotEmpty()) {
            $out[] = 'Works cited';
            $out[] = '-----------';
            foreach ($works as $w) {
                $out[] = $w->full ?: $w->short;
            }
        }
        $name = (\Illuminate\Support\Str::slug($subject->name) ?: 'timeline').'-secondary-lit';

        return response(implode("\n", $out)."\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'.txt"',
        ]);
    }

    /**
     * The order of entries that share a date, after a drag on the Edit page: a list of "type:id", first to last.
     * Every entry must have the same start date; dragging never changes a date.
     */
    public function order(Request $request, Subject $subject)
    {
        // items: the entries around the one moved, top to bottom; each "type:id", or several joined by commas (a group of places)
        $request->validate(['items' => ['required', 'array', 'max:2000'], 'items.*' => ['string', 'regex:/^(locations|events|letters|publications|quotes|documents):\d+(,(locations|events|letters|publications|quotes|documents):\d+)*$/']]);
        $rows = collect($request->input('items'))->map(function (string $row) use ($subject) {
            return collect(explode(',', $row))->map(function (string $item) use ($subject) {
                [$type, $id] = explode(':', $item);

                return $subject->{$type}()->findOrFail((int) $id);
            });
        });
        // Walk the new order: each row goes at the start of its own date, or just after the row before it if that's
        // later. Going past the end of its own date isn't possible (a letter of 1 August can't move to March).
        $keys = [];
        $prev = -INF;
        foreach ($rows as $i => $row) {
            [$a, $b] = $row->first()->span();
            $key = max($a, $prev);
            if ($key >= $b) {
                return response()->json(['message' => $row->first()->dateLabel().' · '.$row->first()->summaryLine()
                    .' can’t go there: that’s outside its date.'], 422);
            }
            $keys[$i] = $key;
            $prev = $key;
        }
        foreach ($rows as $i => $row) {
            foreach ($row as $e) {
                $e::query()->whereKey($e->id)->update(['sort_at' => $keys[$i] > $e->span()[0] ? $keys[$i] : null, 'position' => $i + 1]);
            }
        }

        return response()->json(['ok' => true]);
    }

    /** The whole timeline as a .txt file. */
    public function text(Subject $subject)
    {
        $name = \Illuminate\Support\Str::slug($subject->name) ?: 'timeline';

        return response(\App\Support\TextExport::make($subject), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'.txt"',
        ]);
    }

    public function edit(Subject $subject)
    {
        return view('subjects.form', ['subject' => $subject]);
    }

    public function update(Request $request, Subject $subject)
    {
        $request->merge(['present_quotes' => $request->boolean('present_quotes'), 'present_pictures' => $request->boolean('present_pictures')]);
        $subject->update($request->validate(Subject::rules()));

        return redirect()->route('subjects.entries', $subject)->with('status', 'Saved.');
    }

    public function destroy(Request $request, Subject $subject)
    {
        $request->validate(['confirm' => ['required', 'in:delete']], ['confirm.in' => 'Type delete to confirm.']);
        $subject->delete();

        return redirect()->route('home')->with('status', "Deleted {$subject->name} and everything in it.");
    }
}
