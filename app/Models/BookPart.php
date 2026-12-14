<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A part of a book (chapter, section): a heading in its contents, with the extracts and pictures from it. */
class BookPart extends Model
{
    protected $fillable = ['heading', 'locator', 'caption', 'position'];

    protected static function booted(): void
    {
        // Its extracts and pictures stay, with the book as a whole.
        static::deleting(function (BookPart $part) {
            Extract::where('part_id', $part->id)->update(['part_id' => null]);
            Image::where('imageable_type', (new Publication)->getMorphClass())->where('part_id', $part->id)->update(['part_id' => null]);
        });
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function toTimeline(): array
    {
        return ['id' => $this->id, 'heading' => $this->heading, 'locator' => $this->locator, 'caption' => $this->caption];
    }
}
