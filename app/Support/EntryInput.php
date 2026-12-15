<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\ArchiveDocument;
use App\Models\Person;
use App\Models\Place;
use App\Models\Source;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class EntryInput
{
    /** Checkboxes send nothing when unticked; blank strings become null. */
    public function validated(Request $request, string $class): array
    {
        if ($class::type() === 'locations') {
            $request->merge(['visit' => $request->boolean('visit')]);
        }
        if ($class::hasPresentFlag()) {
            $request->merge(['present' => $request->boolean('present')]);
        }
        if (array_key_exists('circa', $class::fieldRules())) {
            $request->merge(['circa' => $request->boolean('circa')]);
        }
        if (array_key_exists('elsewhere', $class::fieldRules())) {
            $request->merge(['elsewhere' => $request->boolean('elsewhere')]);
        }
        $photos = method_exists($class, 'images') ? [
            'images' => ['prohibited'], // pictures are added by link only; uploads are switched off
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:1000'],
            'order' => ['nullable', 'array'],
            'title_page' => ['nullable', 'integer'],
            'image_links' => ['nullable', 'string', 'max:20000', function ($attribute, $value, $fail) {
                foreach (EntryContents::imageLinks($value) as [$url]) {
                    if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url)) {
                        $fail("\"{$url}\" isn't a web link (it should start with https://).");
                    }
                }
            }],
            // optional: a picture's source from the references, with its page or plate
            'image_sources' => ['nullable', 'array'],
            'image_sources.*' => ['nullable', 'integer'],
            'image_locators' => ['nullable', 'array'],
            'image_locators.*' => ['nullable', 'string', 'max:255'],
            'image_links_source' => ['nullable', 'string', 'max:20'],
            'image_links_source_short' => ['nullable', 'string', 'max:500'],
            'image_links_source_full' => ['nullable', 'string', 'max:2000'],
            'image_links_locator' => ['nullable', 'string', 'max:255'],
        ] : [];
        if ($class === Letter::class && filled($request->input('publication_id'))) {
            $photos['publication_id'] = ['integer', function ($attribute, $value, $fail) use ($request) {
                if (! $request->route('subject')->publications()->whereKey((int) $value)->exists()) {
                    $fail('Pick a publication from this timeline.');
                }
            }];
        }
        if ($class === ArchiveDocument::class) {
            $photos['chapter_id'] = ['nullable', 'required_without:year', 'integer', function ($attribute, $value, $fail) use ($request) {
                if (filled($value) && ! $request->route('subject')->chapters()->whereKey((int) $value)->exists()) {
                    $fail('Choose a chapter from this timeline.');
                }
            }];
        }
        if (method_exists($class, 'source')) {
            $photos += [
                // an id from this timeline's list, "new" with a short form (and full citation), or nothing
                'source_id' => [$class::sourceRequired() ? 'required' : 'nullable', function ($attribute, $value, $fail) use ($request) {
                    if ($value === 'new') {
                        if (blank($request->input('source_short'))) {
                            $fail('Give the new reference a short form, e.g. Knobloch, Nova Stereometria.');
                        }
                    } elseif (! $request->route('subject')->sources()->whereKey((int) $value)->exists()) {
                        $fail('Pick a reference from the list.');
                    }
                }],
                'source_short' => ['nullable', 'string', 'max:255'],
                'source_full' => ['nullable', 'string', 'max:2000'],
            ];
            $request->merge(['source_id' => $request->input('source_id') === 'new' && blank($request->input('source_short')) && ! $class::sourceRequired()
                ? null : $request->input('source_id')]);
        }
        if (method_exists($class, 'extracts')) {
            $photos += [
                'extracts' => ['nullable', 'array', 'max:200'],
                'extracts.*.id' => ['nullable', 'integer'],
                'extracts.*.text' => ['nullable', 'string', 'max:20000'],
                'extracts.*.translation' => ['nullable', 'string', 'max:20000'],
                'extracts.*.locator' => ['nullable', 'string', 'max:255'],
                'extracts.*.source_id' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($request) {
                    if (filled($value) && ! $request->route('subject')->sources()->whereKey((int) $value)->exists()) {
                        $fail('Choose a reference from this timeline.');
                    }
                }],
                'extracts.*.source_locator' => ['nullable', 'string', 'max:255'],
                'extracts.*.part' => ['nullable', 'string', 'max:20'],
            ];
        }
        if (method_exists($class, 'parts')) {
            // a book's contents, or the things to show at a place: "id:5" for one already saved, "new:2" for one added on this form
            $photos += [
                'parts' => ['nullable', 'array', 'max:300'],
                'parts.*.key' => ['nullable', 'string', 'max:20'],
                'parts.*.heading' => ['nullable', 'string', 'max:500'],
                'parts.*.locator' => ['nullable', 'string', 'max:255'],
                'parts.*.caption' => ['nullable', 'string', 'max:1000'],
                'image_parts' => ['nullable', 'array'],
                'image_parts.*' => ['nullable', 'string', 'max:20'],
                'image_links_part' => ['nullable', 'string', 'max:20'],
            ];
        }

        $data = $request->validate(array_merge($class::rules(), ['source_locator' => ['nullable', 'string', 'max:255']], $photos));
        if (method_exists($class, 'source')) {
            $id = $data['source_id'] ?? null;
            $data['source_id'] = $id === 'new'
                ? Source::findOrAdd($request->route('subject'), $data['source_short'], $data['source_full'] ?? null)->id
                : ($id ? (int) $id : null);
            $data['source_locator'] = $data['source_id'] ? ($data['source_locator'] ?? null) : null;
            $photos = array_diff_key($photos, ['source_id' => 1]);
        }
        unset($photos['publication_id']); // keep it: it's a field of the letter

        unset($photos['chapter_id']); // it is a document field, even though its rule was added above
        $data = array_diff_key($data, $photos);

        return match ($class::type()) {
            'locations' => $this->placeOfStay($request, $data),
            'letters' => $this->peopleAndPlacesOfLetter($request, $data),
            default => $data,
        };
    }

    /** A place picked from the timeline's list (an id), or "new" / nothing with its name, coordinates and today's name. */
    private function pickPlace(Request $request, string $idField, string $nameField, ?string $latField = null, ?string $lonField = null, ?string $modernField = null): ?Place
    {
        $subject = $request->route('subject');
        $id = $request->input($idField);
        if (filled($id) && $id !== 'new') {
            $place = $subject->places()->whereKey((int) $id)->first();
            if (! $place) {
                throw ValidationException::withMessages([$idField => 'Pick a place from the list.']);
            }

            return $place;
        }
        // "None" chosen in the list (for a letter's places): the hidden new-place fields don't count
        if ($id === '' && $request->has($idField) && $idField !== 'place_id') {
            return null;
        }
        $name = trim((string) $request->input($nameField));

        return $name === '' ? null : Place::findOrAdd($subject, $name,
            $latField ? $request->input($latField) : null, $lonField ? $request->input($lonField) : null,
            $modernField ? $request->input($modernField) : null);
    }

    /** A stay needs a place with coordinates; its copies of name and coordinates come from the place. */
    private function placeOfStay(Request $request, array $data): array
    {
        if (blank($request->input('place_id')) || $request->input('place_id') === 'new') {
            $request->validate(['place' => ['required'], 'lat' => ['required'], 'lon' => ['required']],
                ['place.required' => 'Pick a place, or give a new one its name.', 'lat.required' => 'A new place needs its latitude: click the map.', 'lon.required' => 'A new place needs its longitude: click the map.']);
        }
        $place = $this->pickPlace($request, 'place_id', 'place', 'lat', 'lon', 'modern');
        if (! $place->located()) {
            throw ValidationException::withMessages(['place_id' => "{$place->name} has no coordinates yet: add them on the Places page."]);
        }

        return ['place_id' => $place->id, 'place' => $place->name, 'modern' => $place->modern, 'lat' => $place->lat, 'lon' => $place->lon] + $data;
    }

    /** The correspondent from People (or a new one), where they were, and where the letter was sent from, from Places. */
    private function peopleAndPlacesOfLetter(Request $request, array $data): array
    {
        $subject = $request->route('subject');
        $pid = $request->input('person_id');
        if (filled($pid) && $pid !== 'new') {
            // picked from People
            $person = $subject->people()->whereKey((int) $pid)->first()
                ?? throw ValidationException::withMessages(['person_id' => 'Pick someone from the list.']);
        } else {
            $request->validate(['correspondent' => ['required', 'string', 'max:255']], ['correspondent.required' => 'Pick the correspondent, or give a new one their name.']);
            $person = Person::findOrAdd($subject, $request->input('correspondent'));
        }
        $there = $this->pickPlace($request, 'correspondent_place_id', 'correspondent_place', 'correspondent_lat', 'correspondent_lon');
        $from = $this->pickPlace($request, 'sent_from_id', 'sent_from');
        $display = $this->pickPlace($request, 'display_place_id', 'display_place');

        return array_merge($data, [
            'display_place_id' => $display?->id,
            'person_id' => $person->id, 'correspondent' => $person->name,
            'correspondent_place_id' => $there?->id, 'correspondent_place' => $there?->name,
            'correspondent_lat' => $there?->lat, 'correspondent_lon' => $there?->lon,
            'sent_from_id' => $from?->id, 'sent_from' => $from?->name,
        ]);
    }
}
