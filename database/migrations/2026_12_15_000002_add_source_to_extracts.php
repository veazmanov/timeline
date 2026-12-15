<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('extracts', function (Blueprint $table) {
            $table->foreignId('source_id')->nullable()->after('part_id')->constrained()->nullOnDelete();
            $table->string('source_locator')->nullable()->after('source_id');
        });
    }

    public function down(): void
    {
        Schema::table('extracts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_id');
            $table->dropColumn('source_locator');
        });
    }
};
