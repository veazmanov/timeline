<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// One picture of a publication can be its title page: the page the book opens at in Present mode.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', fn (Blueprint $table) => $table->boolean('title_page')->default(false));
        // Pictures already captioned "Title page" become the title page (the first one per publication).
        $ids = DB::table('images')->where('imageable_type', App\Models\Publication::class)
            ->whereRaw("lower(trim(caption)) in ('title page', 'title-page', 'titlepage')")
            ->orderBy('position')->orderBy('id')->get(['id', 'imageable_id'])->unique('imageable_id')->pluck('id');
        DB::table('images')->whereIn('id', $ids)->update(['title_page' => true]);
    }

    public function down(): void
    {
        Schema::table('images', fn (Blueprint $table) => $table->dropColumn('title_page'));
    }
};
