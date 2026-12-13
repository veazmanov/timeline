<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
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

    /** Present mode as a deck of 16:9 slides, one per step, for printing to PDF. Secondary lit is left out. */
    public function slides(Subject $subject)
    {
        return $this->map($subject, editing: false, slides: 'slides');
    }

    /**
     * The presenter view: a second window, on your own screen, that drives Present on the projector.
     * It shows the step on screen, the next one, your notes, and the secondary lit to read out.
     */
    public function presenter(Subject $subject)
    {
        $data = $subject->toTimeline() + ['editing' => false, 'channel' => $subject->view_code,
            'presentUrl' => route('subjects.show', $subject)];

        return view('subjects.presenter', compact('subject', 'data'));
    }

    private function map(Subject $subject, bool $editing, bool $viewOnly = false, ?string $slides = null)
    {
        $data = $subject->toTimeline() + ['editing' => $editing, 'editUrls' => null, 'createUrls' => null, 'slides' => $slides];
        if ($editing) {
            // Edit links on the card (the 0 is swapped for each entry's id).
            $data['editUrls'] = collect(Subject::TYPES)->map(fn ($class, $type) => route('entries.edit', [$subject, $type, 0, 'from' => 'map']));
            // "Add in 1613": the 9999 is swapped for the year in view; saving comes back to this map.
            $data['presentUrl'] = route('entries.present', [$subject, 'quotes', 0]); // the in-the-presentation switch on secondary lit
            $data['createUrls'] = collect(Subject::TYPES)->map(fn ($class, $type) => route('entries.create', [$subject, $type, 'year' => 9999, 'from' => 'map']));
        }

        if (! $editing && ! $viewOnly && ! $slides) {
            // Present on the edit link: an edit button on each step, which comes back here afterwards.
            $data['channel'] = $subject->view_code; // the presenter view talks to this window
            $data['presenterUrl'] = route('subjects.presenter', $subject);
            $data['quickEdit'] = collect(Subject::TYPES)->map(fn ($class, $type) => route('entries.edit', [$subject, $type, 0, 'from' => 'present']));
        }

        return view('subjects.show', compact('subject', 'data', 'editing', 'viewOnly', 'slides'));
    }

    /** Everything in date order, as a readable page. */
    public function list(Subject $subject)
    {
        return view('subjects.entries', ['subject' => $subject, 'groups' => $subject->listing(), 'suggestions' => $subject->suggestions()]);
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
        $request->validate(['items' => ['required', 'array', 'max:500'], 'items.*' => ['string', 'regex:/^(locations|events|letters|publications|quotes):\d+$/']]);
        $entries = collect($request->input('items'))->map(function (string $item) use ($subject) {
            [$type, $id] = explode(':', $item);

            return $subject->{$type}()->findOrFail((int) $id);
        });
        abort_if($entries->map->tieKey()->unique()->count() !== 1, 422, 'Only entries with the same date can be reordered.');
        foreach ($entries as $i => $e) {
            $e::query()->whereKey($e->id)->update(['position' => $i + 1]);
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
        $subject->update($request->validate(Subject::rules()));

        return redirect()->route('subjects.entries', $subject)->with('status', 'Saved.');
    }

    /** The "Quotes in Present" switch on the Edit map. */
    public function presentQuotes(Request $request, Subject $subject)
    {
        $subject->update(['present_quotes' => $request->boolean('on')]);

        return response()->json(['present_quotes' => $subject->present_quotes]);
    }

    public function destroy(Request $request, Subject $subject)
    {
        $request->validate(['confirm' => ['required', 'in:delete']], ['confirm.in' => 'Type delete to confirm.']);
        $subject->delete();

        return redirect()->route('home')->with('status', "Deleted {$subject->name} and everything in it.");
    }
}
