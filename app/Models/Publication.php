<?php

namespace App\Models;

class Publication extends Entry
{
    protected $fillable = ['year', 'month', 'day', 'title', 'short_title', 'note', 'url'];

    public static function type(): string
    {
        return 'publications';
    }

    public static function label(): string
    {
        return 'publication';
    }

    public static function fieldRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:1000'],
            'short_title' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:10000'],
            'url' => ['nullable', 'url', 'max:2000'],
        ];
    }

    public function summaryLine(): string
    {
        return $this->short_title ?: $this->title;
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + ['full' => $this->title, 'note' => $this->note, 'url' => $this->url];
    }
}
