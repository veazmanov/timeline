<?php

namespace App\Models;

use App\Support\DateFields;
use App\Support\PartialDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something on a subject's timeline with one date (letters, publications, quotes).
 * Locations extend this too but have a start and an end.
 */
abstract class Entry extends Model
{
    use Recorded;

    protected static function booted(): void
    {
        // Suggestions stay out of everything (map, Present, lists, download) until confirmed.
        static::addGlobalScope('confirmed', fn (Builder $q) => $q->where($q->getModel()->getTable().'.suggested', false));
    }

    /** Every entry, suggestions included. */
    public static function withSuggestions(): Builder
    {
        return static::withoutGlobalScope('confirmed');
    }

    /** URL segment and track name, e.g. "letters". */
    abstract public static function type(): string;

    /** Singular label for headings, e.g. "letter". */
    abstract public static function label(): string;

    /** Plural label, e.g. "letters". */
    public static function pluralLabel(): string
    {
        return \Illuminate\Support\Str::plural(static::label());
    }

    /** Validation rules for the fields this type adds on top of its date(s). */
    abstract public static function fieldRules(): array;

    /** One line describing the entry in lists and on the timeline. */
    abstract public function summaryLine(): string;

    public static function rules(): array
    {
        return DateFields::rules() + static::fieldRules();
    }

    /** Whether this type has the "in the presentation" tick box (places always are). */
    public static function hasPresentFlag(): bool
    {
        return array_key_exists('present', static::fieldRules());
    }

    /** Date fields that belong to this type (prefixes). */
    public static function datePrefixes(): array
    {
        return [''];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function date(): PartialDate
    {
        return new PartialDate($this->year, $this->month, $this->day);
    }

    /** Period covered on the timeline, as decimal years. */
    public function span(): array
    {
        return [$this->date()->start(), $this->date()->end()];
    }

    /**
     * Where it falls in the order (a year, as a fraction): the start of its date, unless dragging on the Edit page
     * put it later within its own date (an event of "1600" after a letter of 1 August 1600).
     */
    public function sortKey(): float
    {
        return round($this->sort_at ?? $this->span()[0], 8); // rounded: a stored key comes back a hair off the date it copied
    }

    /** "c. 1613" when the date is a guess (letters and life events can say so). */
    public function dateLabel(): string
    {
        return ($this->circa ? 'c. ' : '').$this->date()->label();
    }

    public function scopeChronological(Builder $q): Builder
    {
        $p = static::datePrefixes()[0];
        $p = $p === '' ? '' : $p.'_';

        return $q->orderBy($p.'year')->orderByRaw("coalesce({$p}month, 0)")->orderByRaw("coalesce({$p}day, 0)")->orderBy('position')->orderBy('id');
    }

    /** Data for the public timeline page. */
    public function toTimeline(): array
    {
        [$a, $b] = $this->span();

        return ['id' => $this->id, 'type' => static::type(), 'a' => $a, 'b' => $b, 'when' => $this->dateLabel(), 'title' => $this->summaryLine(),
            'caption' => $this->caption, 'present' => $this->present ?? true, 'suggested' => (bool) $this->suggested, 'pos' => (int) $this->position, 'sa' => $this->sort_at];
    }
}
