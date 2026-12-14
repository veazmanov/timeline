<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Place;
use App\Models\Source;
use App\Models\Subject;
use App\Support\PartialDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Suggestions: entries pasted in as JSON (e.g. prepared by Claude from your notes). They wait on the Entries page,
 * hidden from the map, Present and the download, until you confirm or reject each one.
 */
class SuggestionController extends Controller
{
    private const TYPES = [
        'location' => 'locations', 'locations' => 'locations', 'stay' => 'locations',
        'event' => 'events', 'events' => 'events', 'life event' => 'events', 'wedding' => 'events',
        'letter' => 'letters', 'letters' => 'letters',
        'publication' => 'publications', 'publications' => 'publications', 'book' => 'publications',
        'quote' => 'quotes', 'quotes' => 'quotes', 'secondary lit' => 'quotes', 'secondary literature' => 'quotes',
    ];

    public function store(Request $request, Subject $subject)
    {
        $request->validate(['json' => ['nullable', 'string', 'max:2000000'], 'file' => ['nullable', 'file', 'max:4096']]);
        $text = $request->file('file') ? $request->file('file')->get() : (string) $request->input('json');
        $items = json_decode($text, true);
        if (! is_array($items)) {
            return back()->withErrors(['json' => 'That isn\'t valid JSON: it should be a list of entries, [ {…}, {…} ].'])->withInput();
        }
        if (array_is_list($items) === false) {
            $items = [$items];
        }

        [$added, $skipped] = [0, []];
        foreach ($items as $i => $item) {
            try {
                $this->add($subject, (array) $item);
                $added++;
            } catch (\Throwable $e) {
                $skipped[] = '#'.($i + 1).(isset($item['title']) ? ' ('.$item['title'].')' : '').': '.$e->getMessage();
            }
        }

        return redirect()->route('subjects.entries', $subject)
            ->with('status', "Added {$added} ".str('suggestion')->plural($added).'.'.($skipped ? ' Skipped '.count($skipped).': '.implode('; ', $skipped) : ''));
    }

    private function add(Subject $subject, array $item): void
    {
        $type = self::TYPES[strtolower(trim($item['type'] ?? ''))] ?? throw new \InvalidArgumentException('unknown type "'.($item['type'] ?? '').'"');
        $class = Subject::TYPES[$type];
        $date = function ($v, string $p = ''): array {
            if ($v === null || $v === '') {
                return [];
            }
            $d = PartialDate::parse(is_int($v) ? $v : (string) $v);

            return [$p.'year' => $d->year, $p.'month' => $d->month, $p.'day' => $d->day];
        };

        // "c. 1613" (or "ca."/"circa") for a letter, life event or wedding: an approximate date
        if (array_key_exists('circa', $class::fieldRules()) && is_string($item['date'] ?? null) && preg_match('/^\s*(c\.|ca\.|circa)\s*/i', $item['date'], $m)) {
            $item['date'] = substr($item['date'], strlen($m[0]));
            $item['circa'] = true;
        }
        if (strtolower(trim($item['type'])) === 'wedding') { // {"type": "wedding", "date": …, "name_1": …, "name_2": …, "place": …}
            $item['kind'] = 'wedding';
        }
        $fields = collect($item)->except(['type', 'date', 'from', 'to', 'source', 'source_full', 'page', 'images', 'extracts', 'parts'])->all();
        $fields += $type === 'locations' ? $date($item['from'] ?? null, 'start_') + $date($item['to'] ?? $item['from'] ?? null, 'end_') : $date($item['date'] ?? null);
        if ($type === 'locations') {
            $fields += ['label' => 'right', 'visit' => false];
            if (! isset($fields['lat']) && ($known = $subject->places()->whereRaw('lower(name) = ?', [mb_strtolower(trim($fields['place'] ?? ''))])->first())?->located()) {
                $fields += ['lat' => $known->lat, 'lon' => $known->lon];
            }
            Validator::make($fields, ['place' => 'required', 'lat' => 'required|numeric', 'lon' => 'required|numeric'],
                ['lat.required' => 'a new place needs lat and lon'])->validate();
        }
        if ($type === 'letters') {
            $fields += ['direction' => 'sent', 'present' => false];
        } elseif ($class::hasPresentFlag()) {
            $fields += ['present' => true];
        }
        $v = Validator::make($fields, $class::rules());
        if ($v->fails()) {
            throw new \InvalidArgumentException(implode(' ', $v->errors()->all()));
        }

        DB::transaction(function () use ($subject, $class, $fields, $item) {
            /** @var Entry $e */
            $e = new $class(array_intersect_key($fields, array_flip((new $class)->getFillable())));
            $e->subject()->associate($subject);
            $e->suggested = true;
            if (filled($item['source'] ?? null) && method_exists($e, 'source')) {
                [$short, $locator] = Source::split($item['source']);
                $e->source_id = Source::findOrAdd($subject, $short, $item['source_full'] ?? null)->id;
                $e->source_locator = $item['page'] ?? $locator;
            }
            $e->save();
            foreach ((array) ($item['images'] ?? []) as $n => $img) {
                [$url, $caption] = is_array($img) ? [$img['url'] ?? null, $img['caption'] ?? null] : array_pad(preg_split('/\s+/', trim($img), 2), 2, null);
                if ($url && method_exists($e, 'images') && preg_match('#^https?://#i', $url)) {
                    $e->images()->create(['subject_id' => $subject->id, 'link' => $url, 'caption' => $caption, 'position' => $n + 1,
                        'title_page' => (bool) (is_array($img) && ($img['title_page'] ?? false))]);
                }
            }
            foreach ((array) ($item['extracts'] ?? []) as $n => $x) {
                if (method_exists($e, 'extracts') && filled($x['text'] ?? null)) {
                    $e->extracts()->create(['text' => $x['text'], 'translation' => $x['translation'] ?? null, 'locator' => $x['locator'] ?? null, 'position' => $n + 1]);
                }
            }
            // A book's contents: "parts": [{"heading": …, "pages": …, "caption": …, "extracts": [{"text": …}]}]
            $n = method_exists($e, 'extracts') ? (int) ($e->extracts()->max('position') ?? 0) : 0;
            foreach (method_exists($e, 'parts') ? array_values((array) ($item['parts'] ?? [])) : [] as $i => $p) {
                if (blank($p['heading'] ?? null)) {
                    continue;
                }
                $part = $e->parts()->create(['heading' => $p['heading'], 'locator' => $p['pages'] ?? $p['locator'] ?? null,
                    'caption' => $p['caption'] ?? null, 'position' => $i + 1]);
                foreach (method_exists($e, 'extracts') ? (array) ($p['extracts'] ?? []) : [] as $x) {
                    if (filled($x['text'] ?? null)) {
                        $e->extracts()->create(['text' => $x['text'], 'translation' => $x['translation'] ?? null, 'locator' => $x['locator'] ?? null,
                            'position' => ++$n, 'part_id' => $part->id]);
                    }
                }
            }
        });
    }

    /** Confirm one: it joins the timeline like any other entry. */
    public function confirm(Subject $subject, string $type, int $id)
    {
        $class = Subject::TYPES[$type] ?? abort(404);
        $e = $class::withSuggestions()->where('subject_id', $subject->id)->where('suggested', true)->findOrFail($id);
        $e->forceFill(['suggested' => false])->save();

        return redirect()->to(route('subjects.entries', $subject).'#suggestions')->with('status', 'Confirmed: '.$e->summaryLine().'.');
    }

    /** Confirm or reject all of them at once. */
    public function all(Request $request, Subject $subject)
    {
        $confirm = $request->input('do') === 'confirm';
        $n = 0;
        foreach ($subject->suggestions() as $e) {
            $confirm ? $e->forceFill(['suggested' => false])->save() : $e->delete();
            $n++;
        }

        return redirect()->route('subjects.entries', $subject)->with('status', ($confirm ? 'Confirmed ' : 'Rejected ').$n.' '.str('suggestion')->plural($n).'.');
    }
}
