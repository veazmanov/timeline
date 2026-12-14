<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A life event's date can be approximate, as a letter's can: a wedding "c. 1613".
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('life_events', fn (Blueprint $table) => $table->boolean('circa')->default(false));
    }

    public function down(): void
    {
        Schema::table('life_events', fn (Blueprint $table) => $table->dropColumn('circa'));
    }
};
