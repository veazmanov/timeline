<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A book's contents: its parts (chapters, books, sections), in order. Extracts and pictures can belong to one;
// in Present mode the open book goes through them one by one.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_parts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('publication_id')->constrained()->cascadeOnDelete();
            $t->integer('position')->default(0);
            $t->string('heading', 500);          // "Book I, ch. 3: On the nested solids"
            $t->string('locator')->nullable();   // "pp. 12–20"
            $t->string('caption', 1000)->nullable(); // shown in Present
            $t->timestamps();
        });
        // A part that goes leaves its extracts and pictures with the book as a whole (the code sets them to null).
        Schema::table('extracts', fn (Blueprint $t) => $t->unsignedBigInteger('part_id')->nullable()->index());
        Schema::table('images', fn (Blueprint $t) => $t->unsignedBigInteger('part_id')->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('images', fn (Blueprint $t) => $t->dropColumn('part_id'));
        Schema::table('extracts', fn (Blueprint $t) => $t->dropColumn('part_id'));
        Schema::dropIfExists('book_parts');
    }
};
