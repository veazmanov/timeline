<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('year')->nullable();
            $table->unsignedTinyInteger('month')->nullable();
            $table->unsignedTinyInteger('day')->nullable();
            $table->foreignId('chapter_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('title')->nullable();
            $table->string('recipient')->nullable();
            $table->longText('body');
            $table->foreignId('source_id')->constrained()->restrictOnDelete();
            $table->string('source_locator')->nullable();
            $table->string('caption', 500)->nullable();
            $table->boolean('present')->default(true);
            $table->boolean('circa')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->double('sort_at')->nullable();
            $table->boolean('suggested')->default(false);
            $table->timestamps();
            $table->index(['subject_id', 'year', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
