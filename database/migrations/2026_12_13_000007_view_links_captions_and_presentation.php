<?php

use App\Models\Subject;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A second, view-only link per timeline: /v/{view_code} shows Present mode and nothing else.
        Schema::table('subjects', fn (Blueprint $t) => $t->string('view_code', 16)->nullable()->after('code'));
        foreach (DB::table('subjects')->pluck('id') as $id) {
            DB::table('subjects')->where('id', $id)->update(['view_code' => Subject::newCode('view_code')]);
        }
        Schema::table('subjects', fn (Blueprint $t) => $t->unique('view_code'));

        // A short public caption, shown in Present mode (notes stay private).
        foreach (['locations', 'life_events', 'letters', 'publications'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('caption', 500)->nullable());
        }

        // Whether an entry is a step of the presentation. New letters start out of it (there can be hundreds);
        // letters already entered stay in, so nothing disappears from an existing presentation.
        foreach (['life_events' => true, 'publications' => true, 'quotes' => true, 'letters' => false] as $table => $default) {
            Schema::table($table, fn (Blueprint $t) => $t->boolean('present')->default($default));
        }
        DB::table('letters')->update(['present' => true]);
    }

    public function down(): void
    {
        foreach (['life_events', 'publications', 'quotes', 'letters'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('present'));
        }
        foreach (['locations', 'life_events', 'letters', 'publications'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('caption'));
        }
        Schema::table('subjects', function (Blueprint $t) {
            $t->dropUnique(['view_code']);
            $t->dropColumn('view_code');
        });
    }
};
