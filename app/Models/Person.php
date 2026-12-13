<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone the subject corresponded with, kept once; letters point at them. */
class Person extends Model
{
    protected $table = 'people';

    protected $fillable = ['name', 'place_id', 'note'];

    protected static function booted(): void
    {
        static::saved(fn (Person $p) => $p->wasChanged('name') && Letter::where('person_id', $p->id)->update(['correspondent' => $p->name]));
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** Where they usually were: a letter that names no place of its own uses this. */
    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function uses(): int
    {
        return Letter::where('person_id', $this->id)->count();
    }

    public function mergeInto(Person $other): void
    {
        Letter::where('person_id', $this->id)->update(['person_id' => $other->id, 'correspondent' => $other->name]);
        if (! $other->place_id && $this->place_id) {
            $other->update(['place_id' => $this->place_id]);
        }
        $this->delete();
    }

    public static function findOrAdd(Subject $subject, string $name): self
    {
        $name = trim($name);

        return $subject->people()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
            ?? $subject->people()->create(['name' => $name]);
    }
}
