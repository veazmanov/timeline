<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Where an entry with a vague date falls among others, set by dragging on the Edit page: an event dated just
// "1600" can be put after a letter of 1 August 1600. Null: at the start of its date, as before.
return new class extends Migration
{
    private const TABLES = ['locations', 'life_events', 'letters', 'publications', 'quotes'];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->double('sort_at')->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('sort_at'));
        }
    }
};
