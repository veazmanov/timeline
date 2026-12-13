<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// An image can be an uploaded file (path) or a link to one hosted elsewhere, e.g. on drive.vjbe.net (link).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->string('path')->nullable()->change();
            $table->string('link', 2000)->nullable()->after('path');
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn('link');
        });
    }
};
