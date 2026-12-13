<?php

namespace App\Models;

class Letter extends Entry
{
    use HasImages;

    protected $fillable = ['year', 'month', 'day', 'direction', 'correspondent', 'summary', 'reference', 'url', 'caption', 'present'];

    protected $casts = ['present' => 'boolean'];

    public static function type(): string
    {
        return 'letters';
    }

    public static function label(): string
    {
        return 'letter';
    }

    public static function fieldRules(): array
    {
        return [
            'direction' => ['required', 'in:sent,received'],
            'correspondent' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'reference' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:2000'],
            'caption' => ['nullable', 'string', 'max:500'],
            'present' => ['boolean'],
        ];
    }

    public function summaryLine(): string
    {
        return ($this->direction === 'received' ? 'From ' : 'To ').$this->correspondent;
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + ['images' => $this->images->map->toTimeline()->all()] + ['summary' => $this->summary, 'reference' => $this->reference, 'url' => $this->url];
    }
}
