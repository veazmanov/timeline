<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Letters and publications can have photos. */
trait HasImages
{
    protected static function bootHasImages(): void
    {
        // Delete one by one so each file goes too.
        static::deleting(fn ($entry) => $entry->images->each->delete());
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable')->orderByDesc('title_page')->orderBy('position')->orderBy('id'); // a title page comes first
    }
}
