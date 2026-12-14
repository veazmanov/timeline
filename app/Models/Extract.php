<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A passage from a publication, shown with it in Present mode. */
class Extract extends Model
{
    protected $fillable = ['text', 'translation', 'locator', 'position', 'part_id'];

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function toTimeline(): array
    {
        return ['text' => $this->text, 'translation' => $this->translation, 'locator' => $this->locator, 'part' => $this->part_id];
    }
}
