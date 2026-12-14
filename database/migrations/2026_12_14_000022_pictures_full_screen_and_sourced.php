<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Present: secondary lit off unless a window switches it on; each picture shown full screen as you step on.
// Every picture: a caption and a source from the timeline's references (with its page or plate number).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $t) {
            $t->boolean('present_quotes')->default(false)->change();
            $t->boolean('present_pictures')->default(true);
        });
        DB::table('subjects')->update(['present_quotes' => false]);
        Schema::table('images', function (Blueprint $t) {
            $t->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $t->string('source_locator')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $t) {
            $t->dropConstrainedForeignId('source_id');
            $t->dropColumn('source_locator');
        });
        Schema::table('subjects', function (Blueprint $t) {
            $t->dropColumn('present_pictures');
            $t->boolean('present_quotes')->default(true)->change();
        });
    }
};
