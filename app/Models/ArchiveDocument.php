<?php

namespace App\Models;

use App\Support\DateFields;
use App\Support\PartialDate;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A cited archival or historical document that need not have a recipient or known date. */
class ArchiveDocument extends Entry
{
    use HasImages, HasSource;

    protected $table = 'documents';

    protected $fillable = ['year', 'month', 'day', 'chapter_id', 'title', 'recipient', 'body', 'source_id', 'source_locator', 'caption', 'present', 'circa'];

    protected $casts = ['present' => 'boolean', 'circa' => 'boolean'];

    public static function type(): string { return 'documents'; }
    public static function label(): string { return 'document'; }

    public static function fieldRules(): array
    {
        $dates = DateFields::rules(required: false);
        $dates['year'][0] = 'required_without:chapter_id';

        return $dates + [
            'chapter_id' => ['nullable', 'required_without:year', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'recipient' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:200000'],
            'caption' => ['nullable', 'string', 'max:500'],
            'present' => ['boolean'],
            'circa' => ['boolean'],
        ];
    }

    public static function rules(): array
    {
        return static::fieldRules();
    }

    public static function sourceRequired(): bool { return true; }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function date(): PartialDate
    {
        if ($this->year !== null) {
            return parent::date();
        }

        $chapter = $this->chapter;
        return new PartialDate($chapter->start_year, $chapter->start_month, $chapter->start_day);
    }

    public function span(): array
    {
        return $this->year !== null ? parent::span() : [$this->chapter->start(), $this->chapter->end()];
    }

    public function sortKey(): float
    {
        return $this->year !== null ? parent::sortKey() : round($this->sort_at ?? $this->chapter->start(), 8);
    }

    public function dateLabel(): string
    {
        return $this->year === null ? 'Undated' : parent::dateLabel();
    }

    public function summaryLine(): string
    {
        return $this->title ?: ($this->recipient ? 'Document concerning '.$this->recipient : Str::limit(strip_tags($this->body), 80));
    }

    public function toTimeline(): array
    {
        return array_merge(parent::toTimeline(), [
            'title' => $this->title ?: 'Document', 'recipient' => $this->recipient, 'body' => $this->body,
            'reference' => $this->citation(), 'images' => $this->images->map->toTimeline()->all(),
        ]);
    }
}
