<?php

namespace App\Models;

/**
 * A major event in the subject's life: a death in the family, an appointment. A wedding is a kind of its own, with the
 * two names and the place, shown as a wedding invitation.
 */
class LifeEvent extends Entry
{
    use HasImages, HasSource;

    protected $fillable = ['source_id', 'source_locator', 'year', 'month', 'day', 'kind', 'name_1', 'name_2', 'place', 'title', 'note', 'caption', 'present', 'circa', 'elsewhere'];

    protected $casts = ['present' => 'boolean', 'circa' => 'boolean', 'elsewhere' => 'boolean'];

    protected static function booted(): void
    {
        parent::booted();
        // A wedding's title is made from the names, for lists, History and the download; other events have no names.
        static::saving(function (LifeEvent $e) {
            if ($e->isWedding()) {
                $e->elsewhere = false;
                $e->title = "Wedding of {$e->name_1} and {$e->name_2}";
            } else {
                $e->fill(['name_1' => null, 'name_2' => null, 'place' => null]);
            }
        });
    }

    public function isWedding(): bool
    {
        return $this->kind === 'wedding';
    }

    public static function type(): string
    {
        return 'events';
    }

    public static function label(): string
    {
        return 'event';
    }

    public static function fieldRules(): array
    {
        return [
            'kind' => ['nullable', 'in:wedding'],
            'name_1' => ['required_if:kind,wedding', 'nullable', 'string', 'max:100'],
            'name_2' => ['required_if:kind,wedding', 'nullable', 'string', 'max:100'],
            'place' => ['nullable', 'string', 'max:255'],
            'title' => ['required_unless:kind,wedding', 'nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:10000'],
            'caption' => ['nullable', 'string', 'max:500'],
            'present' => ['boolean'],
            'circa' => ['boolean'],
            'elsewhere' => ['boolean'], // part of the story, but not something in the person's own life
        ];
    }

    public function summaryLine(): string
    {
        return $this->title;
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + ['kind' => $this->kind, 'elsewhere' => (bool) $this->elsewhere, 'name1' => $this->name_1, 'name2' => $this->name_2, 'place' => $this->place,
            'images' => $this->images->map->toTimeline()->all(), 'note' => $this->note, 'reference' => $this->citation()];
    }
}
