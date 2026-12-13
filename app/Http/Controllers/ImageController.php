<?php

namespace App\Http\Controllers;

use App\Models\Image;
use App\Models\Subject;
use Illuminate\Support\Facades\Storage;

/** Photos are only reachable through their timeline's private link. */
class ImageController extends Controller
{
    public function show(Subject $subject, Image $image)
    {
        abort_unless($image->subject_id === $subject->id && $image->path && Storage::disk('local')->exists($image->path), 404);

        return response()->file(Storage::disk('local')->path($image->path), [
            'Cache-Control' => 'private, max-age=31536000, immutable', // a photo's file never changes; a new upload is a new image
        ]);
    }
}
