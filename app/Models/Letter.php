<?php

namespace App\Models;

class Letter extends Entry
{
    use HasImages, HasSource;

    protected $fillable = ['year', 'month', 'day', 'display_year', 'display_month', 'display_day', 'display_place_id', 'direction', 'person_id', 'correspondent_place_id', 'sent_from_id', 'correspondent', 'correspondent_place', 'sent_from', 'correspondent_lat', 'correspondent_lon', 'publication_id', 'summary', 'body', 'body_translation', 'source_id', 'source_locator', 'url', 'caption', 'present', 'circa'];

    protected $casts = ['present' => 'boolean', 'circa' => 'boolean', 'correspondent_lat' => 'float', 'correspondent_lon' => 'float'];

    protected static function booted(): void
    {
        parent::booted();
        // However a letter is made (form, import, code), its correspondent and places are in People and Places.
        static::saving(function (Letter $l) {
            if (! $l->subject_id) {
                return;
            }
            $subject = Subject::find($l->subject_id);
            if (! $l->person_id && filled($l->correspondent)) {
                $l->person_id = Person::findOrAdd($subject, $l->correspondent)->id;
            }
            if (! $l->correspondent_place_id && filled($l->correspondent_place)) {
                $l->correspondent_place_id = Place::findOrAdd($subject, $l->correspondent_place, $l->correspondent_lat, $l->correspondent_lon)->id;
            }
            if (! $l->sent_from_id && filled($l->sent_from)) {
                $l->sent_from_id = Place::findOrAdd($subject, $l->sent_from)->id;
            }
        });
    }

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
        return \App\Support\DateFields::rules('display_', required: false) + [
            'direction' => ['required', 'in:sent,received'],
            'correspondent' => ['required_without:person_id', 'nullable', 'string', 'max:255'], // or person_id, from the timeline's People
            'correspondent_place' => ['nullable', 'string', 'max:255'],
            'sent_from' => ['nullable', 'string', 'max:255'],
            'correspondent_lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:correspondent_lon'],
            'correspondent_lon' => ['nullable', 'numeric', 'between:-180,180', 'required_with:correspondent_lat'],
            'display_place' => ['nullable', 'string', 'max:255'],
            'publication_id' => ['nullable', 'integer'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'body' => ['nullable', 'string', 'max:200000'],
            'body_translation' => ['nullable', 'string', 'max:200000'],
            'url' => ['nullable', 'url', 'max:2000'],
            'caption' => ['nullable', 'string', 'max:500'],
            'present' => ['boolean'],
            'circa' => ['boolean'],
        ];
    }


    public function displayPlace(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Place::class, 'display_place_id');
    }

    public function person(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** Where the correspondent was: the letter's own place, else the person's usual one. */
    public function whereabouts(): ?Place
    {
        return $this->correspondent_place_id ? Place::find($this->correspondent_place_id) : $this->person?->place;
    }

    /** Where it was sent from, as a place on the map (sent_from is the name kept with the letter). */
    public function sentFromPlace(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Place::class, 'sent_from_id');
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

    public function displayDate(): \App\Support\PartialDate
    {
        return new \App\Support\PartialDate($this->display_year ?? $this->year, $this->display_year === null ? $this->month : $this->display_month, $this->display_year === null ? $this->day : $this->display_day);
    }

    public function toTimeline(): array
    {
        [$displayA, $displayB] = [$this->displayDate()->start(), $this->displayDate()->end()];
        return parent::toTimeline() + ['displayA' => $displayA, 'displayB' => $displayB,
            'displayWhen' => $this->display_year === null ? $this->dateLabel() : $this->displayDate()->label(),
            'displayPlace' => $this->displayPlace?->name, 'displayPlaceLat' => $this->displayPlace?->lat, 'displayPlaceLon' => $this->displayPlace?->lon] + ['images' => $this->images->map->toTimeline()->all()] + ['summary' => $this->summary, 'body' => $this->body, 'bodyTranslation' => $this->body_translation, 'reference' => $this->citation(), 'url' => $this->url,
            'direction' => $this->direction, 'correspondent' => $this->correspondent, 'place' => $this->correspondent_place ?: $this->person?->place?->name, 'sentFrom' => $this->sent_from,
            'lat' => $this->correspondent_lat, 'lon' => $this->correspondent_lon, 'publicationId' => $this->publication_id,
            'sentLat' => $this->sentFromPlace?->lat, 'sentLon' => $this->sentFromPlace?->lon];
    }
}
