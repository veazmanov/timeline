<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Places, life events, letters and books can have pictures (by link). */
trait HasImages
{
    protected static function bootHasImages(): void
    {
        // Delete one by one so each file goes too.
        // After the entry, so History has already noted its pictures (to put them back on undo).
        static::deleted(function ($entry) {
            $entry->images->each->delete();
        });
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')->orderByDesc('title_page')->orderBy('position')->orderBy('id'); // a title page comes first
    }
}
