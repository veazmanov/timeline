<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Where a letter was sent from, picked from the timeline's places; it heads the letter in Present mode.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', fn (Blueprint $table) => $table->string('sent_from')->nullable());
    }

    public function down(): void
    {
        Schema::table('letters', fn (Blueprint $table) => $table->dropColumn('sent_from'));
    }
};
