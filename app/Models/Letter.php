<?php

namespace App\Models;

class Letter extends Entry
{
    use HasImages, HasSource;

    protected $fillable = ['year', 'month', 'day', 'direction', 'correspondent', 'correspondent_place', 'sent_from', 'correspondent_lat', 'correspondent_lon', 'publication_id', 'summary', 'body', 'body_translation', 'source_id', 'source_locator', 'url', 'caption', 'present'];

    protected $casts = ['present' => 'boolean', 'correspondent_lat' => 'float', 'correspondent_lon' => 'float'];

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
            'correspondent_place' => ['nullable', 'string', 'max:255'],
            'sent_from' => ['nullable', 'string', 'max:255'],
            'correspondent_lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:correspondent_lon'],
            'correspondent_lon' => ['nullable', 'numeric', 'between:-180,180', 'required_with:correspondent_lat'],
            'publication_id' => ['nullable', 'integer'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'body' => ['nullable', 'string', 'max:200000'],
            'body_translation' => ['nullable', 'string', 'max:200000'],
            'url' => ['nullable', 'url', 'max:2000'],
            'caption' => ['nullable', 'string', 'max:500'],
            'present' => ['boolean'],
        ];
    }

    /** The publication it is about: in Present mode the letter opens inside that book. */
    public function publication(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function summaryLine(): string
    {
        return ($this->direction === 'received' ? 'From ' : 'To ').$this->correspondent;
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + ['images' => $this->images->map->toTimeline()->all()] + ['summary' => $this->summary, 'body' => $this->body, 'bodyTranslation' => $this->body_translation, 'reference' => $this->citation(), 'url' => $this->url,
            'direction' => $this->direction, 'correspondent' => $this->correspondent, 'place' => $this->correspondent_place, 'sentFrom' => $this->sent_from,
            'lat' => $this->correspondent_lat, 'lon' => $this->correspondent_lon, 'publicationId' => $this->publication_id];
    }
}
