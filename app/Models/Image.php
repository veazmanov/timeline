<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/** A photo attached to a letter or publication. Served by /t/{code}/images/{id}, never directly. */
class Image extends Model
{
    protected $fillable = ['subject_id', 'path', 'caption', 'position'];

    protected static function booted(): void
    {
        static::deleted(fn (Image $image) => Storage::disk('local')->delete($image->path));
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
        static $codes = []; // one lookup per timeline, not per photo
        $code = $codes[$this->subject_id] ??= Subject::whereKey($this->subject_id)->value('code');

        return route('images.show', ['subject' => $code, 'image' => $this->id]);
    }

    public function toTimeline(): array
    {
        return ['url' => $this->url(), 'caption' => $this->caption];
    }
}
