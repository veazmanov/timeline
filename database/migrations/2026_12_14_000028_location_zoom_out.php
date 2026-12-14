<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// How much further out than usual the map goes at a stay: 0 as usual, 1 twice as much map, 2 four times.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', fn (Blueprint $table) => $table->unsignedTinyInteger('zoom_out')->default(0));

        // Kepler in Graz: far enough out to see the Ottoman frontier in Hungary. Can be changed on the form like any other.
        DB::table('locations')->where('place', 'Graz')->where('visit', false)
            ->whereIn('subject_id', DB::table('subjects')->where('name', 'like', '%Kepler%')->select('id'))
            ->update(['zoom_out' => 1]);
    }

    public function down(): void
    {
        Schema::table('locations', fn (Blueprint $table) => $table->dropColumn('zoom_out'));
    }
};
