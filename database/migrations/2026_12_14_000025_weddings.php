<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A life event can be a wedding: two names and a place, shown as a wedding invitation.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('life_events', function (Blueprint $t) {
            $t->string('kind')->nullable();   // "wedding", or null for any other event
            $t->string('name_1')->nullable();
            $t->string('name_2')->nullable();
            $t->string('place')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('life_events', fn (Blueprint $t) => $t->dropColumn(['kind', 'name_1', 'name_2', 'place']));
    }
};
