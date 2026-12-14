<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** One change to an entry, kept so it can be undone: see the History page. */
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

    public function entryClass(): string
    {
        return Subject::TYPES[$this->entry_type];
    }

    /** The entry as it is now, if it still exists. */
    public function current(): ?Entry
    {
        return $this->entryClass()::withSuggestions()->where('subject_id', $this->subject_id)->find($this->entry_id);
    }

    public function verb(): string
    {
        $label = $this->entryClass()::label();

        return match ($this->action) {
            'created' => 'Added '.$label,
            'updated' => 'Edited '.$label,
            'deleted' => 'Deleted '.$label,
            'restored' => 'Restored '.$label,
            default => ucfirst($this->action).' '.$label,
        };
    }

    /** Whether undoing this still makes sense: the entry is where the change left it. */
    public function undoable(): bool
    {
        if ($this->undone_at || $this->action === 'restored') {
            return false;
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
