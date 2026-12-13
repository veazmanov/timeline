<?php

namespace App\Models;

/** A major event in the subject's life: a marriage, a death in the family, an appointment. */
class LifeEvent extends Entry
{
    use HasImages, HasSource;

    protected $fillable = ['source_id', 'source_locator', 'year', 'month', 'day', 'title', 'note', 'caption', 'present'];

    protected $casts = ['present' => 'boolean'];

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
            'title' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:10000'],
            'caption' => ['nullable', 'string', 'max:500'],
            'present' => ['boolean'],
        ];
    }

    public function summaryLine(): string
    {
        return $this->title;
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + ['images' => $this->images->map->toTimeline()->all(), 'note' => $this->note, 'reference' => $this->citation()];
    }
}
