<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A place or life event that is part of the story without the person being there: Tycho Brahe sees the comet on Hven, 1577.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['locations', 'life_events'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->boolean('elsewhere')->default(false));
        }
    }

    public function down(): void
    {
        foreach (['locations', 'life_events'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('elsewhere'));
        }
    }
};
