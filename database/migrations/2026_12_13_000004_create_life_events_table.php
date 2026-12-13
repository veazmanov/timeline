<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Major life events: births, marriages, deaths, appointments ("Barbara dies", 3 July 1611).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('life_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('year');
            $table->unsignedTinyInteger('month')->nullable();
            $table->unsignedTinyInteger('day')->nullable();
            $table->string('title');
            $table->text('note')->nullable(); // private notes: shown in Edit mode only
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('life_events');
    }
};
