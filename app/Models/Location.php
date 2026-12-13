<?php

namespace App\Models;

use App\Support\DateFields;
use App\Support\PartialDate;

class Location extends Entry
{
    protected $fillable = ['place', 'modern', 'lat', 'lon', 'start_year', 'start_month', 'start_day',
        'end_year', 'end_month', 'end_day', 'visit', 'label', 'note', 'source', 'caption'];

    protected $casts = ['lat' => 'float', 'lon' => 'float', 'visit' => 'boolean'];

    public const LABEL_SIDES = ['right', 'left', 'top', 'bottom'];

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
            'place' => ['required', 'string', 'max:255'],
            'modern' => ['nullable', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
            'visit' => ['boolean'],
            'label' => ['required', 'in:'.implode(',', self::LABEL_SIDES)],
            'note' => ['nullable', 'string', 'max:10000'],
            'source' => ['nullable', 'string', 'max:2000'],
            'caption' => ['nullable', 'string', 'max:500'],
        ];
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
        return $this->place.($this->visit ? ' (visit)' : '');
    }

    public function toTimeline(): array
    {
        return parent::toTimeline() + [
            'place' => $this->place, 'modern' => $this->modern, 'lat' => $this->lat, 'lon' => $this->lon,
            'visit' => $this->visit, 'label' => $this->label, 'note' => $this->note, 'source' => $this->source,
        ];
    }
}
