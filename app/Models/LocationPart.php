<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A thing to show at a place (his calendar, the school), with its own pictures; Present goes through them in turn. */
class LocationPart extends Model
{
    protected $fillable = ['heading', 'locator', 'caption', 'position'];

    protected static function booted(): void
    {
        // Its pictures stay, with the place itself.
        static::deleting(function (LocationPart $part) {
            Image::where('imageable_type', (new Location)->getMorphClass())->where('part_id', $part->id)->update(['part_id' => null]);
        });
    }

    public function toTimeline(): array
    {
        return ['id' => $this->id, 'heading' => $this->heading, 'caption' => $this->caption];
    }
}
