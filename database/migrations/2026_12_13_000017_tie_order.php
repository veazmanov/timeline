<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The order of entries that share a date (several things "in 1613"), set by dragging them on the Edit page.
return new class extends Migration
{
    private const TABLES = ['locations', 'life_events', 'letters', 'publications', 'quotes'];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->integer('position')->default(0));
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('position'));
        }
    }
};
