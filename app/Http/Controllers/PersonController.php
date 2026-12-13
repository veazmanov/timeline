<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Subject;
use Illuminate\Http\Request;

/** The people the subject corresponded with: one entry each, with where they usually were; merge spellings. */
class PersonController extends Controller
{
    public function index(Subject $subject)
    {
        $people = $subject->people()->with('place')->get()->each(fn ($p) => $p->setAttribute('used', $p->uses()));

        return view('people.index', ['subject' => $subject, 'people' => $people, 'places' => $subject->places()->get()]);
    }

    private function rules(Subject $subject): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'place_id' => ['nullable', 'integer', fn ($a, $v, $fail) => $subject->places()->whereKey($v)->exists() || $fail('Pick a place from the list.')],
            'note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function store(Request $request, Subject $subject)
    {
        $d = $request->validate($this->rules($subject));
        $p = Person::findOrAdd($subject, $d['name']);
        $p->update(['place_id' => $d['place_id'] ?? $p->place_id, 'note' => $d['note'] ?? $p->note]);

        return redirect()->route('people.index', $subject)->with('status', 'Added.');
    }

    public function update(Request $request, Subject $subject, Person $person)
    {
        abort_unless($person->subject_id === $subject->id, 404);
        $d = $request->validate($this->rules($subject) + ['merge_into' => ['nullable', 'integer']]);
        $person->update(['name' => trim($d['name']), 'place_id' => $d['place_id'] ?? null, 'note' => $d['note'] ?? null]);
        if ($into = $d['merge_into'] ?? null) {
            $other = $subject->people()->whereKey($into)->whereKeyNot($person->id)->firstOrFail();
            $person->mergeInto($other);

            return redirect()->to(route('people.index', $subject).'#person-'.$other->id)->with('status', 'Merged.');
        }

        return redirect()->to(route('people.index', $subject).'#person-'.$person->id)->with('status', 'Saved.');
    }

    public function destroy(Subject $subject, Person $person)
    {
        abort_unless($person->subject_id === $subject->id, 404);
        abort_if($person->uses() > 0, 422, 'This person still has letters.');
        $person->delete();

        return redirect()->route('people.index', $subject)->with('status', 'Deleted.');
    }
}
