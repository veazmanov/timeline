<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Subject;
use App\Support\DateFields;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ChapterController extends Controller
{
    public function form(Subject $subject, ?int $id = null)
    {
        $chapter = $id ? $subject->chapters()->findOrFail($id) : new Chapter;

        return view('subjects.chapter', compact('subject', 'chapter'));
    }

    public function save(Request $request, Subject $subject, ?int $id = null)
    {
        $chapter = $id !== null ? $subject->chapters()->findOrFail($id) : new Chapter;
        $chapter->fill($request->validate(['title' => ['required', 'string', 'max:255']]
            + DateFields::rules('start_') + DateFields::rules('end_', notBefore: 'start_')));

        foreach ($subject->chapters as $other) {
            $sharesBoundaryYear = (int) $chapter->end_year === (int) $other->start_year
                || (int) $other->end_year === (int) $chapter->start_year;
            if (! $chapter->is($other) && ! $sharesBoundaryYear && $chapter->start() < $other->end() && $other->start() < $chapter->end()) {
                throw ValidationException::withMessages(['start_year' => "This period overlaps “{$other->title}”. Choose a separate period."]);
            }
        }
        $subject->chapters()->save($chapter);

        return redirect(route('subjects.entries', $subject).'#chapter-'.$chapter->id);
    }

    public function destroy(Subject $subject, int $id)
    {
        $chapter = $subject->chapters()->findOrFail($id);
        if ($chapter->documents()->whereNull('year')->exists()) {
            throw ValidationException::withMessages(['chapter' => 'Move or date this chapter’s undated documents before removing it.']);
        }
        $chapter->documents()->update(['chapter_id' => null]);
        $chapter->delete();

        return redirect()->route('subjects.entries', $subject)->with('status', 'Chapter removed. All entries kept.');
    }
}
