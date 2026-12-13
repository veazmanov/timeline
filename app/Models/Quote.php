<?php

namespace App\Models;

use Illuminate\Support\Str;

class Quote extends Entry
{
    use HasSource;
    protected $fillable = ['year', 'month', 'day', 'text', 'source_id', 'source_locator', 'note', 'present'];

    protected $casts = ['present' => 'boolean'];

    public static function type(): string
    {
        return 'quotes';
    }

    public static function label(): string
    {
        return 'secondary lit';
    }

    public static function fieldRules(): array
    {
        return [
            'text' => ['required', 'string', 'max:10000'],
            'note' => ['nullable', 'string', 'max:10000'],
            'present' => ['boolean'],
        ];
    }

    public static function pluralLabel(): string
    {
        return 'secondary lit';
    }

    public static function sourceRequired(): bool
    {
        return true;
    }

    public function summaryLine(): string
    {
        return Str::limit($this->text, 80).' ('.$this->citation().')';
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + ['text' => $this->text, 'source_short' => $this->citation(), 'source_full' => $this->source?->full, 'note' => $this->note];
    }
}
