<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// No more intro slides. Any there are written to storage/app/private/intro-slides.json first, so their text isn't lost.
return new class extends Migration
{
    public function up(): void
    {
        $slides = DB::table('intro_slides')->get();
        $removed = DB::table('changes')->where('entry_type', 'intro')->get(); // slides removed one by one, in History
        if ($slides->isNotEmpty() || $removed->isNotEmpty()) {
            $saved = Storage::disk('local')->put('intro-slides.json', json_encode(compact('slides', 'removed'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            throw_unless($saved, RuntimeException::class, 'Could not write intro-slides.json, so the intro slides are still there.');
        }
        DB::table('changes')->where('entry_type', 'intro')->delete(); // nothing to restore them into
        Schema::drop('intro_slides');
    }

    public function down(): void
    {
        (require __DIR__.'/2026_12_14_000023_intro_slides.php')->up(); // the table, empty
    }
};
