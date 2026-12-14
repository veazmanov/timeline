<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Slides before the map in Present: the title, the speaker, the scene. Each with a heading, some text and
// optionally a picture (with its caption and source, like every picture).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intro_slides', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->integer('position')->default(0);
            $t->string('heading', 500);
            $t->text('body')->nullable();
            $t->string('image_link', 2000)->nullable();
            $t->string('image_caption', 1000)->nullable();
            $t->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $t->string('source_locator')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intro_slides');
    }
};
