<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\Subject;
use Illuminate\Http\Request;

/** The slides before the map in Present, edited together on one page. */
class IntroController extends Controller
{
    public function edit(Subject $subject)
    {
        return view('intro.edit', ['subject' => $subject, 'slides' => $subject->introSlides()->get(), 'sources' => $subject->sources()->get()]);
    }

    public function update(Request $request, Subject $subject)
    {
        $request->validate([
            'slides' => ['nullable', 'array', 'max:50'],
            'slides.*.id' => ['nullable', 'integer'],
            'slides.*.heading' => ['nullable', 'string', 'max:500'],
            'slides.*.body' => ['nullable', 'string', 'max:20000'],
            'slides.*.image_link' => ['nullable', 'url:http,https', 'max:2000'],
            'slides.*.image_caption' => ['nullable', 'string', 'max:1000', 'required_with:slides.*.image_link'],
            'slides.*.source_id' => ['nullable', 'integer', 'required_with:slides.*.image_link'],
            'slides.*.source_locator' => ['nullable', 'string', 'max:255'],
        ], [
            'slides.*.image_caption.required_with' => 'A slide with a picture needs a caption for it.',
            'slides.*.source_id.required_with' => 'A slide with a picture needs its source (from the references).',
        ]);
        $mine = $subject->introSlides()->get()->keyBy('id');
        $refs = $subject->sources()->pluck('id')->all();
        $position = 0;
        foreach (array_values((array) $request->input('slides', [])) as $row) {
            $slide = isset($row['id']) ? $mine->get((int) $row['id']) : null;
            $heading = trim((string) ($row['heading'] ?? ''));
            if ($heading === '') {
                $slide?->delete();

                continue;
            }
            $link = trim((string) ($row['image_link'] ?? '')) ?: null;
            $fields = ['heading' => $heading, 'body' => trim((string) ($row['body'] ?? '')) ?: null, 'position' => ++$position,
                'image_link' => $link, 'image_caption' => $link ? trim((string) ($row['image_caption'] ?? '')) : null,
                'source_id' => $link && in_array((int) ($row['source_id'] ?? 0), $refs, true) ? (int) $row['source_id'] : null,
                'source_locator' => $link ? (trim((string) ($row['source_locator'] ?? '')) ?: null) : null];
            $slide ? $slide->update($fields) : $subject->introSlides()->create($fields);
        }

        return redirect()->route('intro.edit', $subject)->with('status', 'Saved. The intro comes before the map in Present.');
    }

    /** Remove: the slide goes there and then, without saving the rest of the page. */
    public function remove(Subject $subject, int $slide)
    {
        $change = Change::remove($subject->introSlides()->findOrFail($slide), 'intro', $subject);

        return response()->json(['undo' => route('history.undo', [$subject, $change])]);
    }
}
