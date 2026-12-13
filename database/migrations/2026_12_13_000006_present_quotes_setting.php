<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Whether Present mode shows quotes from the secondary literature: decided in Edit mode, per timeline.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', fn (Blueprint $t) => $t->boolean('present_quotes')->default(true)->after('basemap'));
    }

    public function down(): void
    {
        Schema::table('subjects', fn (Blueprint $t) => $t->dropColumn('present_quotes'));
    }
};
