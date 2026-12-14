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
    use HasSource; // where the picture comes from: a reference, with its page or plate

    protected $fillable = ['subject_id', 'path', 'link', 'caption', 'position', 'title_page', 'part_id', 'source_id', 'source_locator'];

    protected $casts = ['title_page' => 'boolean'];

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

    /** Set while rendering the view-only page, so photo URLs never reveal the edit link. */
    public static bool $viaViewLink = false;

    public function url(): string
    {
        if ($this->link) {
            return $this->link;
        }
        static $codes = []; // one lookup per timeline and link, not per photo
        $column = self::$viaViewLink ? 'view_code' : 'code';
        $code = $codes[$column][$this->subject_id] ??= Subject::whereKey($this->subject_id)->value($column);

        return route(self::$viaViewLink ? 'images.view' : 'images.show', ['subject' => $code, 'image' => $this->id]);
    }

    public function toTimeline(): array
    {
        return ['url' => $this->url(), 'caption' => $this->caption, 'titlePage' => $this->title_page, 'part' => $this->part_id, 'source' => $this->citation()];
    }
}
