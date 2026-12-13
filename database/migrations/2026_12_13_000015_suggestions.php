<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Entries can arrive as suggestions (e.g. prepared by Claude from your notes): hidden everywhere until you confirm them.
return new class extends Migration
{
    private const TABLES = ['locations', 'life_events', 'letters', 'publications', 'quotes'];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->boolean('suggested')->default(false)->index());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('suggested'));
        }
    }
};
