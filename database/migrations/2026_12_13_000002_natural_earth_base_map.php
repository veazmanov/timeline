<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The self-hosted Natural Earth map becomes the default: move every timeline off the outside tile servers.
// (Any other map can still be picked in a timeline's settings.)
return new class extends Migration
{
    public function up(): void
    {
        DB::table('subjects')->update(['basemap' => 'natural']);
    }

    public function down(): void {}
};
