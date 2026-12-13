<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index()
    {
        return view('subjects.index', ['subjects' => Subject::orderBy('name')->withCount(array_keys(Subject::TYPES))->get()]);
    }

    /** The map and timeline. */
    public function show(Subject $subject)
    {
        $data = $subject->toTimeline();
        // Edit links on the card, for signed-in editors (the 0 is swapped for each entry's id).
        $data['editUrls'] = auth()->check()
            ? collect(Subject::TYPES)->map(fn ($class, $type) => route('entries.edit', [$subject, $type, 0]))
            : null;

        return view('subjects.show', compact('subject', 'data'));
    }

    /** Everything in date order, as a readable page. */
    public function list(Subject $subject)
    {
        return view('subjects.list', ['subject' => $subject, 'entries' => $subject->everything()]);
    }

    public function create()
    {
        return view('subjects.form', ['subject' => new Subject(['basemap' => 'plain'])]);
    }

    public function store(Request $request)
    {
        $subject = Subject::create($request->validate(Subject::rules()));

        return redirect()->route('subjects.show', $subject)->with('status', 'Created. Add locations, letters, publications and quotes from the list page.');
    }

    public function edit(Subject $subject)
    {
        return view('subjects.form', ['subject' => $subject]);
    }

    public function update(Request $request, Subject $subject)
    {
        $subject->update($request->validate(Subject::rules($subject)));

        return redirect()->route('subjects.list', $subject)->with('status', 'Saved.');
    }

    public function destroy(Request $request, Subject $subject)
    {
        $request->validate(['confirm' => ['required', 'in:'.$subject->slug]], ['confirm.in' => 'Type the slug to confirm.']);
        $subject->delete();

        return redirect()->route('home')->with('status', "Deleted {$subject->name} and everything in it.");
    }
}
