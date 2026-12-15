<?php

namespace App\Http\Controllers;

use App\Models\Source;
use App\Models\Subject;
use Illuminate\Http\Request;

/** The timeline's references: one place to correct a work's short form and full citation, merge duplicates, add new ones. */
class SourceController extends Controller
{
    public function bibliography(Subject $subject)
    {
        return view('sources.bibliography', ['subject' => $subject, 'sources' => $subject->sources()->orderBy('position')->orderBy('id')->get(),
            'viewOnly' => request()->routeIs('sources.bibliography')]);
    }

    public function view(Subject $subject, int $source)
    {
        $source = $subject->sources()->findOrFail($source);
        $locator = mb_strimwidth(trim((string) request()->query('locator', 'Preface')), 0, 255) ?: 'Preface';

        return view('sources.view', compact('subject', 'source', 'locator') + ['viewOnly' => true]);
    }

    public function index(Subject $subject)
    {
        $sources = $subject->sources()->orderBy('position')->orderBy('id')->get()->each(fn ($s) => $s->setAttribute('used', $s->uses()));

        return view('sources.index', compact('subject', 'sources'));
    }

    public function store(Request $request, Subject $subject)
    {
        $data = $request->validate(['short' => ['required', 'string', 'max:255'], 'full' => ['nullable', 'string', 'max:2000'], 'cover_url' => $this->coverUrlRules()]);
        $source = Source::findOrAdd($subject, $data['short'], $data['full'] ?? null);
        if (filled($data['cover_url'] ?? null)) {
            $source->update(['cover_url' => trim($data['cover_url'])]);
        }

        return redirect()->route('sources.index', $subject)->with('status', 'Added.');
    }

    public function update(Request $request, Subject $subject, Source $source)
    {
        abort_unless($source->subject_id === $subject->id, 404);
        $data = $request->validate([
            'short' => ['required', 'string', 'max:255'],
            'full' => ['nullable', 'string', 'max:2000'],
            'merge_into' => ['nullable', 'integer'],
            'cover_url' => $this->coverUrlRules(),
        ]);
        $source->update(['short' => trim($data['short']), 'full' => filled($data['full'] ?? null) ? trim($data['full']) : null,
            'cover_url' => filled($data['cover_url'] ?? null) ? trim($data['cover_url']) : null]);
        if ($into = $data['merge_into'] ?? null) {
            $other = $subject->sources()->whereKey($into)->whereKeyNot($source->id)->firstOrFail();
            $source->mergeInto($other);

            return redirect()->to(route('sources.index', $subject).'#source-'.$other->id)->with('status', 'Merged.');
        }

        return redirect()->to(route('sources.index', $subject).'#source-'.$source->id)->with('status', 'Saved.');
    }

    public function order(Request $request, Subject $subject)
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['required', 'integer', 'distinct']])['ids'];
        $expected = $subject->sources()->pluck('id')->sort()->values()->all();
        abort_unless(collect($ids)->sort()->values()->all() === $expected, 422);
        foreach ($ids as $position => $id) {
            $subject->sources()->whereKey($id)->update(['position' => $position + 1]);
        }

        return response()->json(['saved' => true]);
    }

    private function coverUrlRules(): array
    {
        return ['nullable', 'url', 'max:2000', function ($attribute, $value, $fail) {
            if (filled($value) && ! preg_match('#^https?://#i', $value)) {
                $fail('The cover image must be an http or https link.');
            }
        }];
    }

    public function destroy(Subject $subject, Source $source)
    {
        abort_unless($source->subject_id === $subject->id, 404);
        abort_if($source->uses() > 0, 422, 'This reference is still cited.');
        $source->delete();

        return redirect()->route('sources.index', $subject)->with('status', 'Deleted.');
    }
}
