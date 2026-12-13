<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cites a work from the timeline's central list of sources, with its own page or number. */
trait HasSource
{
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /** The short citation with the page, e.g. "Knobloch, *Nova Stereometria*, p. 17", or null. */
    public function citation(): ?string
    {
        return $this->source?->cite($this->source_locator);
    }

    /** Whether this type must cite a source (quotes do). */
    public static function sourceRequired(): bool
    {
        return false;
    }
}
