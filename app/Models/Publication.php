<?php

namespace App\Models;

class Publication extends Entry
{
    use HasImages, HasSource;

    protected $fillable = ['source_id', 'source_locator', 'year', 'month', 'day', 'title', 'title_translated', 'short_title', 'note', 'url', 'caption', 'present'];

    protected $casts = ['present' => 'boolean'];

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
            'title_translated' => ['nullable', 'string', 'max:1000'],
            'short_title' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:10000'],
            'url' => ['nullable', 'url', 'max:2000'],
            'caption' => ['nullable', 'string', 'max:500'],
            'present' => ['boolean'],
        ];
    }

    public function extracts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Extract::class)->orderBy('position')->orderBy('id');
    }

    /** Its contents: parts (chapters, sections) in order, each with its own extracts and pictures. */
    public function parts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookPart::class)->orderBy('position')->orderBy('id');
    }

    /** Letters about this publication, which open inside the book in Present mode. */
    public function letters(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Letter::class)->chronological();
    }

    public function summaryLine(): string
    {
        return $this->short_title ?: $this->title;
    }

    public function toTimeline(?Subject $subject = null): array
    {
        return parent::toTimeline() + ['images' => $this->images->map->toTimeline()->all(), 'extracts' => $this->extracts->map(fn (Extract $extract) => $extract->toTimeline($subject))->all(),
            'parts' => $this->parts->map->toTimeline()->all()] + ['full' => $this->title, 'translated' => $this->title_translated, 'note' => $this->note, 'url' => $this->url, 'reference' => $this->citation(),
            'letters' => $this->letters->pluck('id')->all()];
    }
}
