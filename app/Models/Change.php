<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * One change to an entry, kept so it can be undone: see the History page.
 * "removed" is something taken out of an entry on its form (a part, extract or picture), or an intro slide: those have
 * entry_type "intro" and the slide's id.
 */
class Change extends Model
{
    protected $fillable = ['subject_id', 'entry_type', 'entry_id', 'action', 'label', 'fields', 'before', 'undone_at'];

    protected $casts = ['fields' => 'array', 'before' => 'array', 'undone_at' => 'datetime'];

    /** Fields that change without meaning anything to you. */
    public const QUIET = ['updated_at', 'created_at', 'position', 'sort_at', 'suggested'];

    /** While true (restoring, undoing in bulk), nothing is recorded. */
    public static bool $paused = false;

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** Delete a part, extract, picture or intro slide, noting it here so it can be put back. */
    public static function remove(Model $item, string $kind, Subject $subject, ?Entry $entry = null): self
    {
        return DB::transaction(function () use ($item, $kind, $subject, $entry) {
            $what = trim((string) ($item->heading ?? $item->text ?? $item->caption)) ?: 'no caption';
            $before = ['kind' => $kind, 'attributes' => $item->getRawOriginal()];
            if ($kind === 'parts') { // what was in it stays with the whole, and goes back into it on undo
                foreach (['images', 'extracts'] as $in) {
                    $before[$in] = method_exists($entry, $in) ? $entry->{$in}()->where('part_id', $item->id)->pluck('id')->all() : [];
                }
            }
            // An uploaded picture's file stays on the disk (deleteQuietly), or undo would bring back a broken picture.
            $item instanceof Image ? $item->deleteQuietly() : $item->delete();

            return self::create(['subject_id' => $subject->id, 'entry_type' => $entry ? $entry::type() : 'intro', 'entry_id' => $entry->id ?? $item->id,
                'action' => 'removed', 'label' => mb_strimwidth(($entry ? $entry->summaryLine().' · ' : '').$what, 0, 250, '…'), 'before' => $before]);
        });
    }

    /** The parts, extracts, pictures or intro slides that a "removed" item was one of. */
    private function siblings(): \Illuminate\Database\Eloquent\Relations\Relation
    {
        return $this->entry_type === 'intro' ? $this->subject->introSlides() : $this->current()->{$this->before['kind']}();
    }

    public function entryClass(): string
    {
        return Subject::TYPES[$this->entry_type];
    }

    /** The entry as it is now, if it still exists. */
    public function current(): ?Entry
    {
        if ($this->entry_type === 'intro') {
            return null;
        }

        return $this->entryClass()::withSuggestions()->where('subject_id', $this->subject_id)->find($this->entry_id);
    }

    public function verb(): string
    {
        if ($this->entry_type === 'intro') {
            return 'Removed intro slide';
        }
        $label = $this->entryClass()::label();

        return match ($this->action) {
            'created' => 'Added '.$label,
            'updated' => 'Edited '.$label,
            'deleted' => 'Deleted '.$label,
            'restored' => 'Restored '.$label,
            'removed' => 'Removed '.['parts' => 'part', 'extracts' => 'extract', 'images' => 'picture'][$this->before['kind']].' from '.$label,
            default => ucfirst($this->action).' '.$label,
        };
    }

    /** Whether undoing this still makes sense: the entry is where the change left it. */
    public function undoable(): bool
    {
        if ($this->undone_at || $this->action === 'restored') {
            return false;
        }
        if ($this->action === 'removed') {
            return ($this->entry_type === 'intro' || $this->current()) && ! $this->siblings()->whereKey($this->before['attributes']['id'])->exists();
        }

        return $this->action === 'deleted' ? $this->current() === null : $this->current() !== null;
    }

    /** Put things back as they were before this change. Returns the entry, or null when it was an addition being taken away. */
    public function undo(): ?Entry
    {
        abort_unless($this->undoable(), 409, 'This change can no longer be undone.');

        return DB::transaction(function () {
            $entry = null;
            if ($this->action === 'deleted') {
                $entry = $this->recreate();
            } elseif ($this->action === 'removed') {
                $this->putBack();
                $entry = $this->current();
            } elseif ($this->action === 'updated') {
                $entry = $this->current();
                $entry->forceFill($this->before)->save();
            } else { // created: undoing an addition takes it away again (and that, in turn, can be undone)
                $this->current()->delete();
            }
            $this->forceFill(['undone_at' => now()])->save();

            return $entry;
        });
    }

    /** Something removed on a form back where it was, with its own id. */
    private function putBack(): void
    {
        $a = $this->before['attributes'];
        // what it pointed to may have gone in the meantime
        if (($a['source_id'] ?? null) && ! $this->subject->sources()->whereKey($a['source_id'])->exists()) {
            $a['source_id'] = null;
        }
        if (($a['part_id'] ?? null) && ! $this->current()->parts()->whereKey($a['part_id'])->exists()) {
            $a['part_id'] = null;
        }
        if (($a['title_page'] ?? false) && $this->siblings()->where('title_page', true)->exists()) {
            $a['title_page'] = false; // another one has been picked since
        }
        $item = $this->siblings()->getRelated()->newInstance()->forceFill($a);
        $item->save();
        foreach (['images', 'extracts'] as $in) {
            if ($this->before[$in] ?? []) {
                $this->current()->{$in}()->whereKey($this->before[$in])->whereNull('part_id')->update(['part_id' => $item->id]);
            }
        }
    }

    /** A deleted entry back, with its own id, pictures, extracts and the letters that were inside it. */
    private function recreate(): Entry
    {
        $b = $this->before;
        $class = $this->entryClass();
        $entry = (new $class)->forceFill($b['attributes']);
        $entry->exists = false;
        $entry->saveQuietly(); // as it was: no hooks rewriting places or people
        foreach ($b['parts'] ?? [] as $part) { // with their own ids, which the extracts and pictures below point to
            $entry->parts()->forceCreate(array_diff_key($part, array_flip(['publication_id'])));
        }
        foreach ($b['images'] ?? [] as $img) {
            Image::forceCreate(array_diff_key($img, array_flip(['id'])) + ['imageable_type' => $entry->getMorphClass(), 'imageable_id' => $entry->id]);
        }
        foreach ($b['extracts'] ?? [] as $x) {
            $entry->extracts()->forceCreate(array_diff_key($x, array_flip(['id', 'publication_id'])));
        }
        if ($b['letters'] ?? null) {
            Letter::withSuggestions()->whereIn('id', $b['letters'])->where('subject_id', $entry->subject_id)->update(['publication_id' => $entry->id]);
        }
        self::create(['subject_id' => $this->subject_id, 'entry_type' => $this->entry_type, 'entry_id' => $entry->id,
            'action' => 'restored', 'label' => $this->label]);

        return $entry;
    }
}
