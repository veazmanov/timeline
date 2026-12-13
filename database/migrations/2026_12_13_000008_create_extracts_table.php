<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Extracts from a publication: a passage, where it is (p. 12), and a translation, in an order you choose.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained()->cascadeOnDelete();
            $table->text('text');
            $table->text('translation')->nullable();
            $table->string('locator')->nullable(); // "p. 12", "ch. 3"
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extracts');
    }
};
