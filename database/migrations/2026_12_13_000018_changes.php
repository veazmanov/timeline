<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Recent changes to a timeline's entries, each with what was there before, so a delete or an edit can be undone.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->string('entry_type');               // locations, events, letters, publications, quotes
            $t->unsignedBigInteger('entry_id');
            $t->string('action');                   // created, updated, deleted, restored
            $t->string('label');                    // "Oct 1613 · To Bernegger", as it was
            $t->json('fields')->nullable();         // updated: the names of the fields that changed
            $t->json('before')->nullable();         // updated: their old values; deleted: the whole entry, with pictures and extracts
            $t->timestamp('undone_at')->nullable();
            $t->timestamps();
            $t->index(['subject_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('changes');
    }
};
