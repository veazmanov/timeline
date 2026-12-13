<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A letter's date can be approximate: shown as "c. 1613".
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', fn (Blueprint $table) => $table->boolean('circa')->default(false));
    }

    public function down(): void
    {
        Schema::table('letters', fn (Blueprint $table) => $table->dropColumn('circa'));
    }
};
