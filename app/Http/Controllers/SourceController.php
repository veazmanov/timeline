<?php

namespace App\Http\Controllers;

use App\Models\Source;
use App\Models\Subject;
use Illuminate\Http\Request;

/** The timeline's references: one place to correct a work's short form and full citation, merge duplicates, add new ones. */
class SourceController extends Controller
{
    public function index(Subject $subject)
    {
        $sources = $subject->sources()->get()->each(fn ($s) => $s->setAttribute('used', $s->uses()));

        return view('sources.index', compact('subject', 'sources'));
    }

    public function store(Request $request, Subject $subject)
    {
        $data = $request->validate(['short' => ['required', 'string', 'max:255'], 'full' => ['nullable', 'string', 'max:2000']]);
        Source::findOrAdd($subject, $data['short'], $data['full'] ?? null);

        return redirect()->route('sources.index', $subject)->with('status', 'Added.');
    }

    public function update(Request $request, Subject $subject, Source $source)
    {
        abort_unless($source->subject_id === $subject->id, 404);
        $data = $request->validate([
            'short' => ['required', 'string', 'max:255'],
            'full' => ['nullable', 'string', 'max:2000'],
            'merge_into' => ['nullable', 'integer'],
        ]);
        $source->update(['short' => trim($data['short']), 'full' => filled($data['full'] ?? null) ? trim($data['full']) : null]);
        if ($into = $data['merge_into'] ?? null) {
            $other = $subject->sources()->whereKey($into)->whereKeyNot($source->id)->firstOrFail();
            $source->mergeInto($other);

            return redirect()->to(route('sources.index', $subject).'#source-'.$other->id)->with('status', 'Merged.');
        }

        return redirect()->to(route('sources.index', $subject).'#source-'.$source->id)->with('status', 'Saved.');
    }

    public function destroy(Subject $subject, Source $source)
    {
        abort_unless($source->subject_id === $subject->id, 404);
        abort_if($source->uses() > 0, 422, 'This reference is still cited.');
        $source->delete();

        return redirect()->route('sources.index', $subject)->with('status', 'Deleted.');
    }
}
