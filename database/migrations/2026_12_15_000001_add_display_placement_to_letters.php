<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->integer('display_year')->nullable();
            $table->tinyInteger('display_month')->nullable();
            $table->tinyInteger('display_day')->nullable();
            $table->foreignId('display_place_id')->nullable()->constrained('places')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('display_place_id');
            $table->dropColumn(['display_year', 'display_month', 'display_day']);
        });
    }
};
