<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Where the correspondent was, and the publication a letter is about (it then opens inside that book in Present mode).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->string('correspondent_place')->nullable();
            $table->decimal('correspondent_lat', 9, 6)->nullable();
            $table->decimal('correspondent_lon', 9, 6)->nullable();
            $table->foreignId('publication_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('publication_id');
            $table->dropColumn(['correspondent_place', 'correspondent_lat', 'correspondent_lon']);
        });
    }
};
