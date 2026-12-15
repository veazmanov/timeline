<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A passage from a publication, shown with it in Present mode. */
class Extract extends Model
{
    protected $fillable = ['text', 'translation', 'locator', 'position', 'part_id', 'source_id', 'source_locator'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function toTimeline(?Subject $subject = null): array
    {
        $locator = $this->source_id ? ($this->source_locator ?: 'Preface') : null;

        return [
            'text' => $this->text, 'translation' => $this->translation, 'locator' => $this->locator, 'part' => $this->part_id,
            'sourceId' => $this->source_id, 'sourceShort' => $this->source?->short, 'sourceLocator' => $locator,
            'sourceHref' => $this->source_id && $subject ? route('sources.view', [
                'subject' => $subject->view_code, 'source' => $this->source_id, 'locator' => $locator,
            ]) : null,
        ];
    }
}
