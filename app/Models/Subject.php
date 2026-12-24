<?php

namespace App\Models;

use App\Support\DateFields;
use App\Support\PartialDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;
use Random\Randomizer;

class Subject extends Model
{
    /** Entry types, in the order their tracks appear. */
    public const TYPES = [
        'locations' => Location::class,
        'events' => LifeEvent::class,
        'letters' => Letter::class,
        'publications' => Publication::class,
        'quotes' => Quote::class,
        'documents' => ArchiveDocument::class,
    ];

    /** Letters and digits that can't be mistaken for each other (no l, o, 0, 1), as in the feedback hat. */
    public const ALPHABET = 'abcdefghijkmnpqrstuvwxyz23456789';

    /** 32^10 ≈ 10^15 possible links: the link is the only key, so it is longer than the hat's 7. */
    public const CODE_LENGTH = 10;

    /** Base map tiles, keyed by what the page script knows (public/js/basemap.js). */
    public const BASEMAPS = [
        'natural' => 'Natural Earth: land, water and rivers, no names (from this server, no outside requests)',
        'plain' => 'Plain: land and water, no names (CARTO)',
        'esri-terrain' => 'Terrain, no names or borders (Esri)',
        'esri-relief' => 'Shaded relief, no names or borders (Esri)',
        'esri-physical' => 'Physical, no names (Esri, detailed only to zoom 8)',
        'esri-gray' => 'Light grey, no names (Esri)',
        'osm' => 'OpenStreetMap: modern names and roads',
        'topo' => 'OpenTopoMap: contours, modern names',
        'none' => 'None: just the places',
    ];

    protected $fillable = ['name', 'subtitle', 'description', 'born_year', 'born_month', 'born_day',
        'died_year', 'died_month', 'died_day', 'basemap', 'present_quotes', 'present_pictures', 'is_public'];

    protected $casts = ['is_public' => 'boolean', 'present_quotes' => 'boolean', 'present_pictures' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    protected static function booted(): void
    {
        // The database removes the rows (cascade); this removes the photo files.
        static::deleted(fn (Subject $s) => \Illuminate\Support\Facades\Storage::disk('local')->deleteDirectory("images/{$s->id}"));
    }

    /** A fresh random code for the edit link (code) or the view-only link (view_code). */
    public static function newCode(string $column = 'code'): string
    {
        do {
            $code = (new Randomizer)->getBytesFromString(self::ALPHABET, self::CODE_LENGTH);
        } while (self::where('code', $code)->orWhere('view_code', $code)->exists());

        return $code;
    }

    /** A new timeline with its own private link. */
    public static function start(array $attributes): self
    {
        $subject = new self($attributes + ['basemap' => 'natural']);
        $subject->code = self::newCode();
        $subject->view_code = self::newCode('view_code');
        $subject->save();

        return $subject;
    }

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'basemap' => ['required', Rule::in(array_keys(self::BASEMAPS))],
            'present_quotes' => ['boolean'],
            'present_pictures' => ['boolean'],
            'is_public' => ['boolean'],
        ] + DateFields::rules('born_', required: false) + DateFields::rules('died_', required: false, notBefore: 'born_');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('start_year')->orderBy('start_month')->orderBy('start_day');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class)->chronological();
    }

    public function events(): HasMany
    {
        return $this->hasMany(LifeEvent::class)->chronological();
    }

    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class)->chronological();
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class)->chronological();
    }

    public function places(): HasMany
    {
        return $this->hasMany(Place::class)->orderBy('name');
    }

    public function people(): HasMany
    {
        return $this->hasMany(Person::class)->orderBy('name');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class)->orderBy('short');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->chronological();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ArchiveDocument::class)->orderBy('year')->orderBy('position')->orderBy('id');
    }

    /** Entries waiting for you to confirm or reject them, in date order. */
    public function suggestions()
    {
        return collect(self::TYPES)->flatMap(fn ($class) => $class::withSuggestions()->where('subject_id', $this->id)->where('suggested', true)->get())
            ->sortBy(fn (Entry $e) => [$e->span()[0], $e->id])->values();
    }

    public function born(): ?PartialDate
    {
        return $this->born_year === null ? null : new PartialDate($this->born_year, $this->born_month, $this->born_day);
    }

    public function died(): ?PartialDate
    {
        return $this->died_year === null ? null : new PartialDate($this->died_year, $this->died_month, $this->died_day);
    }

    public function lifespan(): string
    {
        $b = $this->born()?->year;
        $d = $this->died()?->year;

        if ($b && ! $d) {
            return 'born '.$b;
        }

        return $b || $d ? ($b ?? '?').'–'.$d : '';
    }

    /** All entries of every type, oldest first. */
    public function everything()
    {
        $this->loadMissing(array_merge(array_keys(self::TYPES), ['locations.images.source', 'events.images.source', 'letters.images.source', 'publications.images.source', 'documents.images.source', 'locations.images', 'locations.parts', 'events.images', 'letters.images', 'publications.images', 'documents.images', 'publications.extracts.source', 'publications.parts', 'locations.source', 'quotes.source', 'letters.source', 'events.source', 'publications.source', 'documents.source', 'documents.chapter', 'publications.letters', 'letters.publication', 'letters.person.place', 'letters.sentFromPlace', 'letters.displayPlace']));

        return collect(array_keys(self::TYPES))
            ->flatMap(fn ($t) => $this->{$t})
            ->sortBy(fn (Entry $e) => [$e->sortKey(), (int) $e->position, array_search($e::type(), array_keys(self::TYPES)), $e->id])
            ->values();
    }

    /**
     * Everything for the list page, with stays that share their dates (and visit flag) folded into one group,
     * e.g. Leonberg, Ellmendingen, Adelberg and Maulbronn, 1575–1589. Each item is a collection of entries.
     */
    public function listing(bool $narrativeOrder = false)
    {
        $entries = $this->everything();
        if ($narrativeOrder) {
            $typeOrder = array_flip(array_keys(self::TYPES));
            $entries = $entries->sortBy(fn (Entry $e) => [
                $narrativeOrder && $e instanceof Letter ? $e->displayDate()->start() : $e->sortKey(),
                (int) $e->position, $typeOrder[$e::type()] ?? 0, $e->id,
            ])->values();
        }
        $groups = [];
        foreach ($entries as $e) {
            $key = $e instanceof Location && ! $e->elsewhere
                ? 'loc:'.$e->startDate()->iso().':'.$e->endDate()->iso().':'.(int) $e->visit
                : $e::type().':'.$e->id;
            ($groups[$key] ??= collect())->push($e);
        }

        return collect(array_values($groups));
    }

    /** Everything the timeline page needs, as plain arrays. */
    public function toTimeline(): array
    {
        $this->loadMissing(array_merge(array_keys(self::TYPES), ['locations.images.source', 'events.images.source', 'letters.images.source', 'publications.images.source', 'documents.images.source', 'locations.images', 'locations.parts', 'events.images', 'letters.images', 'publications.images', 'documents.images', 'publications.extracts.source', 'publications.parts', 'locations.source', 'quotes.source', 'letters.source', 'events.source', 'publications.source', 'documents.source', 'documents.chapter', 'publications.letters', 'letters.publication', 'letters.person.place', 'letters.sentFromPlace', 'letters.displayPlace']));
        $tracks = [];
        foreach (array_keys(self::TYPES) as $t) {
            $tracks[$t] = $this->{$t}->map(fn ($entry) => $entry instanceof Publication
                ? $entry->toTimeline($this)
                : $entry->toTimeline())->values()->all();
        }
        $spans = collect($tracks)->flatten(1);
        $t0 = $this->born()?->start() ?? $spans->min('a');
        $t1 = $this->died()?->end() ?? $spans->max('b');
        if ($t0 === null || $t1 === null) {
            $t0 = $t1 = null;
        }

        return [
            'name' => $this->name,
            'born' => $this->born()?->start(),
            't0' => $t0 === null ? null : min($t0, $spans->min('a') ?? $t0),
            't1' => $t1 === null ? null : max($t1, $spans->max('b') ?? $t1),
            'basemap' => $this->basemap,
            'presentQuotes' => $this->present_quotes ?? false,
            'presentPictures' => $this->present_pictures ?? true,
            'geoBase' => asset('geo'),
            'geoVersion' => max(0, ...array_map('filemtime', glob(public_path('geo/*.json')) ?: [])), // any of them new: browsers fetch them again
            'tilesBase' => asset('tiles'),
            // 0 until bin/build-relief has made the relief tiles; then the map shows them.
            'glo90Version' => @filemtime(public_path('tiles/glo90/ready')) ?: 0,
            'reliefVersion' => @filemtime(public_path('tiles/relief/0/0/0.webp')) ?: 0,
            'chapters' => $this->chapters->map(fn (Chapter $chapter) => [
                'title' => $chapter->title, 'a' => $chapter->start(), 'b' => $chapter->end(),
            ])->all(),
            'tracks' => $tracks,
        ];
    }
}
