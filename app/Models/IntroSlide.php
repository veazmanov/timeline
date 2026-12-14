<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A slide before the map in Present: the title, the speaker, the scene. */
class IntroSlide extends Model
{
    use HasSource; // its picture's source

    protected $fillable = ['heading', 'body', 'image_link', 'image_caption', 'source_id', 'source_locator', 'position'];

    public function toTimeline(): array
    {
        return ['id' => $this->id, 'heading' => $this->heading, 'body' => $this->body,
            'image' => $this->image_link ? ['url' => $this->image_link, 'caption' => $this->image_caption, 'source' => $this->citation()] : null];
    }
}
