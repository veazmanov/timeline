<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * References become a central list per timeline: a source is a work ("Knobloch, *Nova Stereometria*", with its
 * full Chicago citation), and each place, quote, letter, life event or publication that cites it adds its own
 * page or number ("p. 17", "no. 669"). Existing references are split into work + page; identical works merge.
 */
return new class extends Migration
{
    private const TABLES = ['locations', 'quotes', 'letters', 'life_events', 'publications'];

    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('short');            // Chicago short form of the work, e.g. Knobloch, *Nova Stereometria*
            $table->text('full')->nullable();   // full bibliography entry
            $table->timestamps();
        });
        foreach (self::TABLES as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
                $table->string('source_locator')->nullable(); // p. 17, no. 669
            });
        }

        $works = []; // [subject_id][key] => source id
        $source = function (int $subject, string $short, ?string $full) use (&$works) {
            $key = self::key($short);
            if ($id = $works[$subject][$key] ?? null) {
                $row = DB::table('sources')->find($id);
                $update = [];
                if (! $row->full && $full) {
                    $update['full'] = $full;
                }
                if (! str_contains($row->short, '*') && str_contains($short, '*')) {
                    $update['short'] = $short; // keep the version with italics
                }
                $update && DB::table('sources')->where('id', $id)->update($update);

                return $id;
            }

            return $works[$subject][$key] = DB::table('sources')->insertGetId(['subject_id' => $subject, 'short' => $short, 'full' => $full ?: null,
                'created_at' => now(), 'updated_at' => now()]);
        };
        $convert = function (string $table, string $column, ?string $fullColumn = null) use ($source) {
            foreach (DB::table($table)->whereNotNull($column)->where($column, '!=', '')->get() as $row) {
                [$short, $locator] = self::split($row->{$column});
                DB::table($table)->where('id', $row->id)->update([
                    'source_id' => $source($row->subject_id, $short, $fullColumn ? $row->{$fullColumn} : null), 'source_locator' => $locator]);
            }
        };
        $convert('quotes', 'source_short', 'source_full'); // first, so works get their full citation
        $convert('locations', 'source');
        $convert('letters', 'reference');

        Schema::table('quotes', fn (Blueprint $table) => $table->dropColumn(['source_short', 'source_full']));
        Schema::table('locations', fn (Blueprint $table) => $table->dropColumn('source'));
        Schema::table('letters', fn (Blueprint $table) => $table->dropColumn('reference'));
    }

    /** "Knobloch, *Nova Stereometria* p. 17-18" → ["Knobloch, *Nova Stereometria*", "p. 17-18"]; "KGW 17, no. 669" → ["KGW 17", "no. 669"]. */
    public static function split(string $text): array
    {
        $t = rtrim(trim($text), '. ');
        if (preg_match('/^(.*?)[,\s]\s*((?:pp?\.|nos?\.|nr\.|fols?\.|ff?\.|ch\.|vol\.|letter)\s*\S.*|\d[\d\s\-–,]*[a-z]?)$/iu', $t, $m) && trim($m[1], " ,") !== '') {
            return [trim($m[1], " ,"), trim($m[2])];
        }

        return [trim($text), null];
    }

    public static function key(string $short): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim(str_replace('*', '', $short), " .,")));
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('source_short')->default('');
            $table->text('source_full')->default('');
        });
        Schema::table('locations', fn (Blueprint $table) => $table->text('source')->nullable());
        Schema::table('letters', fn (Blueprint $table) => $table->string('reference')->nullable());
        $cite = fn ($row) => ($s = DB::table('sources')->find($row->source_id)) ? $s->short.($row->source_locator ? ', '.$row->source_locator : '') : null;
        foreach (DB::table('quotes')->whereNotNull('source_id')->get() as $r) {
            DB::table('quotes')->where('id', $r->id)->update(['source_short' => $cite($r), 'source_full' => DB::table('sources')->where('id', $r->source_id)->value('full') ?? '']);
        }
        foreach (['locations' => 'source', 'letters' => 'reference'] as $t => $c) {
            foreach (DB::table($t)->whereNotNull('source_id')->get() as $r) {
                DB::table($t)->where('id', $r->id)->update([$c => $cite($r)]);
            }
        }
        foreach (self::TABLES as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropConstrainedForeignId('source_id');
                $table->dropColumn('source_locator');
            });
        }
        Schema::dropIfExists('sources');
    }
};
