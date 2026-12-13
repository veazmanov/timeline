<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Models\Subject;
use Illuminate\Http\Request;

/** The timeline's places: correct a name or position once and every stay and letter follows; merge duplicates. */
class PlaceController extends Controller
{
    public function index(Subject $subject)
    {
        $places = $subject->places()->get()->each(fn ($p) => $p->setAttribute('used', $p->uses()));

        return view('places.index', compact('subject', 'places'));
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'modern' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lon'],
            'lon' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
        ];
    }

    public function store(Request $request, Subject $subject)
    {
        $d = $request->validate($this->rules());
        Place::findOrAdd($subject, $d['name'], $d['lat'] ?? null, $d['lon'] ?? null, $d['modern'] ?? null);

        return redirect()->route('places.index', $subject)->with('status', 'Added.');
    }

    public function update(Request $request, Subject $subject, Place $place)
    {
        abort_unless($place->subject_id === $subject->id, 404);
        $d = $request->validate($this->rules() + ['merge_into' => ['nullable', 'integer']]);
        if ($place->uses() && \App\Models\Location::query()->where('place_id', $place->id)->exists() && (blank($d['lat'] ?? null))) {
            return back()->withErrors(['lat' => 'Stays need coordinates: this place is a stay.'])->withInput();
        }
        $place->update(['name' => trim($d['name']), 'modern' => filled($d['modern'] ?? null) ? trim($d['modern']) : null,
            'lat' => $d['lat'] ?? null, 'lon' => $d['lon'] ?? null]);
        if ($into = $d['merge_into'] ?? null) {
            $other = $subject->places()->whereKey($into)->whereKeyNot($place->id)->firstOrFail();
            $place->mergeInto($other);

            return redirect()->to(route('places.index', $subject).'#place-'.$other->id)->with('status', 'Merged.');
        }

        return redirect()->to(route('places.index', $subject).'#place-'.$place->id)->with('status', 'Saved.');
    }

    public function destroy(Subject $subject, Place $place)
    {
        abort_unless($place->subject_id === $subject->id, 404);
        abort_if($place->uses() > 0, 422, 'This place is still used.');
        $place->delete();

        return redirect()->route('places.index', $subject)->with('status', 'Deleted.');
    }
}
