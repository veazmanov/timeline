<?php

namespace App\Models;

use App\Support\DateFields;
use App\Support\PartialDate;

class Location extends Entry
{
    use HasImages, HasSource; // pictures: a portrait of someone he met there, a view of the town
    protected $fillable = ['place_id', 'place', 'modern', 'lat', 'lon', 'start_year', 'start_month', 'start_day',
        'end_year', 'end_month', 'end_day', 'visit', 'elsewhere', 'label', 'zoom_out', 'note', 'source_id', 'source_locator', 'caption'];

    protected $casts = ['lat' => 'float', 'lon' => 'float', 'visit' => 'boolean', 'elsewhere' => 'boolean', 'zoom_out' => 'integer'];

    protected static function booted(): void
    {
        parent::booted();
        // However a stay is made (form, import, code), its place is one of the timeline's Places.
        static::saving(function (Location $l) {
            if ($l->elsewhere) {
                $l->visit = false; // not there at all
            }
            if (! $l->place_id && filled($l->place) && $l->subject_id) {
                $l->place_id = Place::findOrAdd(Subject::find($l->subject_id), $l->place, $l->lat, $l->lon, $l->modern)->id;
            }
        });
    }

    public const LABEL_SIDES = ['right', 'left', 'top', 'bottom'];

    /** How much of the map to show around it (zoom_out). */
    public const ZOOMS = ['as usual', 'wider: twice as much map', 'much wider: four times as much'];

    public static function type(): string
    {
        return 'locations';
    }

    public static function label(): string
    {
        return 'location';
    }

    public static function datePrefixes(): array
    {
        return ['start', 'end'];
    }

    public static function rules(): array
    {
        return DateFields::rules('start_') + DateFields::rules('end_', notBefore: 'start_') + static::fieldRules();
    }

    public static function fieldRules(): array
    {
        return [
            // the place comes from the timeline's Places (place_id), or is added from these when new
            'place' => ['nullable', 'string', 'max:255'],
            'modern' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lon' => ['nullable', 'numeric', 'between:-180,180'],
            'visit' => ['boolean'],
            'elsewhere' => ['boolean'], // part of the story, but not where the person was
            'label' => ['required', 'in:'.implode(',', self::LABEL_SIDES)],
            'zoom_out' => ['sometimes', 'integer', 'between:0,'.(count(self::ZOOMS) - 1)],
            'note' => ['nullable', 'string', 'max:10000'],
            'caption' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function placeRecord(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Place::class, 'place_id');
    }

    public function startDate(): PartialDate
    {
        return new PartialDate($this->start_year, $this->start_month, $this->start_day);
    }

    public function endDate(): PartialDate
    {
        return new PartialDate($this->end_year, $this->end_month, $this->end_day);
    }

    public function date(): PartialDate
    {
        return $this->startDate();
    }

    public function span(): array
    {
        return [$this->startDate()->start(), $this->endDate()->end()];
    }

    public function dateLabel(): string
    {
        $a = $this->startDate()->label();
        $b = $this->endDate()->label();

        return $a === $b ? $a : "{$a} – {$b}";
    }

    public function summaryLine(): string
    {
        return $this->place.($this->elsewhere ? ' (elsewhere)' : ($this->visit ? ' (visit)' : ''));
    }

    /** Things to show while he's here, in order, each with its own pictures. */
    public function parts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LocationPart::class)->orderBy('position')->orderBy('id');
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + [
            'place' => $this->place, 'modern' => $this->modern, 'lat' => $this->lat, 'lon' => $this->lon,
            'visit' => $this->visit, 'elsewhere' => (bool) $this->elsewhere, 'label' => $this->label, 'zoomOut' => (int) $this->zoom_out, 'note' => $this->note, 'source' => $this->citation(),
            'images' => $this->images->map->toTimeline()->all(), 'parts' => $this->parts->map->toTimeline()->all(),
        ];
    }
}
