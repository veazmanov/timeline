<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The things to show at a place (his calendar, the school, a portrait of his teacher), each with its own pictures
// (images.part_id). In Present mode → goes through them one by one while he's there, like the parts of a book.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_parts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('location_id')->constrained()->cascadeOnDelete();
            $t->integer('position')->default(0);
            $t->string('heading', 500);              // "His calendar for 1595"
            $t->string('locator')->nullable();       // unused for places; kept so both kinds of part look alike
            $t->string('caption', 1000)->nullable(); // shown in Present
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_parts');
    }
};
