<?php

namespace App\Models;

use Illuminate\Support\Str;

class Quote extends Entry
{
    protected $fillable = ['year', 'month', 'day', 'text', 'source_full', 'source_short', 'note', 'present'];

    protected $casts = ['present' => 'boolean'];

    public static function type(): string
    {
        return 'quotes';
    }

    public static function label(): string
    {
        return 'quote';
    }

    public static function fieldRules(): array
    {
        return [
            'text' => ['required', 'string', 'max:10000'],
            'source_full' => ['required', 'string', 'max:2000'],
            'source_short' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:10000'],
            'present' => ['boolean'],
        ];
    }

    public function summaryLine(): string
    {
        return Str::limit($this->text, 80).' ('.$this->source_short.')';
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + ['text' => $this->text, 'source_short' => $this->source_short, 'source_full' => $this->source_full, 'note' => $this->note];
    }
}
