<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\Publication;
use App\Models\Source;
use Illuminate\Http\Request;

final class EntryContents
{
    /** "https://… optional caption" per line → [url, caption] pairs. */
    public static function imageLinks(?string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = preg_split('/\s+/', $line, 2);
            $out[] = [$parts[0], isset($parts[1]) ? trim($parts[1]) : null];
        }

        return $out;
    }

    /** Its parts, pictures and extracts, as far as this kind of entry has them. */
    public function save(Request $request, Entry $entry): void
    {
        $parts = $this->saveParts($request, $entry);
        $this->savePhotos($request, $entry, $parts);
        $this->saveExtracts($request, $entry, $parts);
    }

    /**
     * A book's contents, in the order shown on the form: blank ones go (their extracts and pictures
     * stay, with the book as a whole). Returns each form key ("id:5", "new:2") with its part's id.
     */
    private function saveParts(Request $request, Entry $entry): array
    {
        if (! method_exists($entry, 'parts')) {
            return [];
        }
        if (! $request->has('parts')) { // contents not on this form: the parts there are stay as they are
            return $entry->parts()->pluck('id')->mapWithKeys(fn ($id) => ['id:'.$id => $id])->all();
        }
        $mine = $entry->parts()->get()->keyBy('id');
        $ids = [];
        $position = 0;
        foreach (array_values((array) $request->input('parts')) as $row) {
            $key = (string) ($row['key'] ?? '');
            $existing = str_starts_with($key, 'id:') ? $mine->get((int) substr($key, 3)) : null;
            $heading = trim((string) ($row['heading'] ?? ''));
            if ($heading === '') {
                $existing?->delete();

                continue;
            }
            $fields = ['heading' => $heading, 'locator' => trim((string) ($row['locator'] ?? '')) ?: null,
                'caption' => trim((string) ($row['caption'] ?? '')) ?: null, 'position' => ++$position];
            $part = $existing ? tap($existing)->update($fields) : $entry->parts()->create($fields);
            $ids[$key] = $part->id;
        }
        $entry->unsetRelation('parts');

        return $ids;
    }

    /** The part a form value ("id:5", "new:2", "") points to, if it still exists. */
    private static function partId(?string $key, array $parts): ?int
    {
        return $parts[(string) $key] ?? null;
    }

    /** Add pictures by link, and update the captions, sources and order of those there. (Earlier uploads live in storage/app/private/images.) */
    private function savePhotos(Request $request, Entry $entry, array $parts = []): void
    {
        if (! method_exists($entry, 'images')) {
            return;
        }
        $mine = $entry->images()->get()->keyBy('id');
        foreach ((array) $request->input('captions', []) as $id => $caption) {
            $mine->get((int) $id)?->update(['caption' => $caption]);
        }
        $refs = $entry->subject->sources()->pluck('id')->all(); // only this timeline's references
        foreach ((array) $request->input('image_sources', []) as $id => $source) {
            $mine->get((int) $id)?->update(['source_id' => in_array((int) $source, $refs, true) ? (int) $source : null,
                'source_locator' => trim((string) $request->input("image_locators.{$id}")) ?: null]);
        }
        if ($request->has('image_parts')) { // which part of the book each picture is from
            foreach ((array) $request->input('image_parts') as $id => $key) {
                $mine->get((int) $id)?->update(['part_id' => self::partId($key, $parts)]);
            }
        }
        // The order they were put in on the form (the ← → buttons), new links after them.
        $position = 0;
        foreach (array_values((array) $request->input('order', [])) as $id) {
            $mine->get((int) $id)?->update(['position' => ++$position]);
        }
        $position = max($position, (int) $entry->images()->max('position'));
        $links = self::imageLinks($request->input('image_links'));
        $source = null;
        if ($links) { // the source of the new pictures, if given: one of the references, or a new one
            $pick = $request->input('image_links_source');
            $full = $request->input('image_links_source_full');
            $short = $request->input('image_links_source_short') ?: mb_strimwidth((string) $full, 0, 250, '…'); // only a full citation: that names it
            $source = $pick === 'new'
                ? (filled($short) ? Source::findOrAdd($entry->subject, $short, $full)->id : null)
                : (in_array((int) $pick, $refs, true) ? (int) $pick : null);
        }
        foreach ($links as [$url, $caption]) {
            $added[] = $entry->images()->create(['subject_id' => $entry->subject_id, 'link' => $url, 'caption' => $caption, 'position' => ++$position,
                'part_id' => self::partId($request->input('image_links_part'), $parts),
                'source_id' => $source, 'source_locator' => trim((string) $request->input('image_links_locator')) ?: null]);
        }
        $this->saveTitlePage($request, $entry, $added ?? []);
    }

    /** A publication's title page: the one picked on the form, or else a picture just added with the caption "Title page". */
    private function saveTitlePage(Request $request, Entry $entry, array $added): void
    {
        if (! $entry instanceof Publication) {
            return;
        }
        if ($request->has('title_page')) {
            $id = $request->integer('title_page') ?: null;
            $entry->images()->update(['title_page' => false]);
            $id && $entry->images()->whereKey($id)->update(['title_page' => true]);
        }
        if (! $entry->images()->where('title_page', true)->exists()) {
            collect($added)->first(fn ($img) => preg_match('/^title[ -]?page$/i', trim((string) $img->caption)))?->update(['title_page' => true]);
        }
        $entry->unsetRelation('images');
    }

    /** Extracts come as a list in the order shown on the form: blank ones go. */
    private function saveExtracts(Request $request, Entry $entry, array $parts = []): void
    {
        if (! method_exists($entry, 'extracts') || ! $request->has('extracts')) {
            return;
        }
        $mine = $entry->extracts()->get()->keyBy('id');
        $position = 0;
        foreach (array_values((array) $request->input('extracts')) as $row) {
            $existing = isset($row['id']) ? $mine->get((int) $row['id']) : null;
            $text = trim((string) ($row['text'] ?? ''));
            if ($text === '') {
                $existing?->delete();

                continue;
            }
            $fields = ['text' => $text, 'translation' => trim((string) ($row['translation'] ?? '')) ?: null,
                'locator' => trim((string) ($row['locator'] ?? '')) ?: null, 'position' => ++$position,
                'source_id' => filled($row['source_id'] ?? null) ? (int) $row['source_id'] : null,
                'source_locator' => filled($row['source_id'] ?? null) ? (trim((string) ($row['source_locator'] ?? '')) ?: 'Preface') : null,
                'part_id' => self::partId($row['part'] ?? null, $parts)];
            $existing ? $existing->update($fields) : $entry->extracts()->create($fields);
        }
    }
}
