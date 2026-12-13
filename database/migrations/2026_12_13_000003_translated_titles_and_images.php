<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // e.g. Astronomia nova → New Astronomy
        Schema::table('publications', function (Blueprint $table) {
            $table->string('title_translated', 1000)->nullable()->after('title');
        });

        // Photos for letters and publications (title pages, figures, the letter itself).
        // Files live in storage/app/private/images/{subject_id}/ (the "local" disk) and are only served through the timeline's private link.
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->morphs('imageable');
            $table->string('path');
            $table->string('caption', 1000)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('images');
        Schema::table('publications', fn (Blueprint $table) => $table->dropColumn('title_translated'));
    }
};
