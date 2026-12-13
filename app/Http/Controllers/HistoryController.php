<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\Subject;

/** Recent changes to a timeline's entries, each undoable while the entry is where the change left it. */
class HistoryController extends Controller
{
    public function index(Subject $subject)
    {
        $changes = Change::where('subject_id', $subject->id)->latest('id')->limit(300)->get();

        return view('history.index', ['subject' => $subject, 'days' => $changes->groupBy(fn (Change $c) => $c->created_at->toDateString())]);
    }

    public function undo(Subject $subject, Change $change)
    {
        abort_unless($change->subject_id === $subject->id, 404);
        if (! $change->undoable()) {
            return back()->with('status', 'That can no longer be undone: the entry has changed since.');
        }
        $entry = $change->undo();
        $done = match ($change->action) {
            'deleted' => 'Restored',
            'created' => 'Took away again',
            default => 'Undid the edit to',
        };
        $to = $entry ? route('subjects.entries', $subject).'#'.$entry::type().'-'.$entry->id : route('history.index', $subject);

        return redirect()->to($to)->with('status', $done.': '.$change->label.'.');
    }
}
