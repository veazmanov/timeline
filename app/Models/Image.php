<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * A photo attached to a life event, letter or publication: either uploaded (served by /t/{code}/images/{id},
 * never directly) or a link to an image hosted elsewhere (e.g. drive.vjbe.net).
 */
class Image extends Model
{
    protected $fillable = ['subject_id', 'path', 'link', 'caption', 'position'];

    protected static function booted(): void
    {
        // An uploaded file goes with its image; a linked one belongs to its own site and stays.
        static::deleted(fn (Image $image) => $image->path && Storage::disk('local')->delete($image->path));
    }

    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }

    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function url(): string
    {
        if ($this->link) {
            return $this->link;
        }
        static $codes = []; // one lookup per timeline, not per photo
        $code = $codes[$this->subject_id] ??= Subject::whereKey($this->subject_id)->value('code');

        return route('images.show', ['subject' => $code, 'image' => $this->id]);
    }

    public function toTimeline(): array
    {
        return ['url' => $this->url(), 'caption' => $this->caption];
    }
}
