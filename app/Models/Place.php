<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A place in a timeline, kept once: stays, letters and people point at it. */
class Place extends Model
{
    protected $fillable = ['name', 'modern', 'lat', 'lon'];

    protected $casts = ['lat' => 'float', 'lon' => 'float'];

    protected static function booted(): void
    {
        // Everything that shows the place keeps a copy of it; edit the place and the copies follow.
        static::saved(fn (Place $p) => $p->wasChanged(['name', 'modern', 'lat', 'lon']) && $p->spread());
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function located(): bool
    {
        return $this->lat !== null && $this->lon !== null;
    }

    /** Copy name and coordinates into the stays and letters that use this place. */
    public function spread(): void
    {
        Location::where('place_id', $this->id)->update(['place' => $this->name, 'modern' => $this->modern]
            + ($this->located() ? ['lat' => $this->lat, 'lon' => $this->lon] : []));
        Letter::where('correspondent_place_id', $this->id)->update(['correspondent_place' => $this->name,
            'correspondent_lat' => $this->lat, 'correspondent_lon' => $this->lon]);
        Letter::where('sent_from_id', $this->id)->update(['sent_from' => $this->name]);
    }

    public function uses(): int
    {
        return Location::where('place_id', $this->id)->count()
            + Letter::where('correspondent_place_id', $this->id)->orWhere('sent_from_id', $this->id)->orWhere('display_place_id', $this->id)->count()
            + Person::where('place_id', $this->id)->count();
    }

    public function mergeInto(Place $other): void
    {
        Location::where('place_id', $this->id)->update(['place_id' => $other->id]);
        Letter::where('correspondent_place_id', $this->id)->update(['correspondent_place_id' => $other->id]);
        Letter::where('sent_from_id', $this->id)->update(['sent_from_id' => $other->id]);
        Letter::where('display_place_id', $this->id)->update(['display_place_id' => $other->id]);
        Person::where('place_id', $this->id)->update(['place_id' => $other->id]);
        if (! $other->located() && $this->located()) {
            $other->fill(['lat' => $this->lat, 'lon' => $this->lon]);
        }
        $other->modern ??= $this->modern;
        $other->save();
        $other->spread();
        $this->delete();
    }

    /** The place with this name (case aside), or a new one. Coordinates fill in a place that has none. */
    public static function findOrAdd(Subject $subject, string $name, $lat = null, $lon = null, ?string $modern = null): self
    {
        $name = trim($name);
        $found = $subject->places()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
        if ($found) {
            if (! $found->located() && $lat !== null && $lon !== null) {
                $found->update(['lat' => $lat, 'lon' => $lon]);
            }
            if (! $found->modern && filled($modern)) {
                $found->update(['modern' => $modern]);
            }

            return $found;
        }

        return $subject->places()->create(['name' => $name, 'lat' => $lat, 'lon' => $lon, 'modern' => filled($modern) ? $modern : null]);
    }
}
