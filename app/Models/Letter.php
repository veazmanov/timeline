<?php

namespace App\Models;

class Letter extends Entry
{
    use HasImages;

    protected $fillable = ['year', 'month', 'day', 'direction', 'correspondent', 'summary', 'body', 'body_translation', 'reference', 'url', 'caption', 'present'];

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
            'body' => ['nullable', 'string', 'max:200000'],
            'body_translation' => ['nullable', 'string', 'max:200000'],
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
        return parent::toTimeline() + ['images' => $this->images->map->toTimeline()->all()] + ['summary' => $this->summary, 'body' => $this->body, 'bodyTranslation' => $this->body_translation, 'reference' => $this->reference, 'url' => $this->url];
    }
}
