<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Places and people become central lists per timeline, like references. Stays and letters point at them;
 * each keeps a copy of the name (and coordinates), which is updated whenever the place or person is edited.
 * Existing names are collected into the lists: the same name is the same place or person.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('modern')->nullable();          // where it is today
            $table->decimal('lat', 9, 6)->nullable();       // a correspondent's town may not be located yet
            $table->decimal('lon', 9, 6)->nullable();
            $table->timestamps();
        });
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('place_id')->nullable()->constrained()->nullOnDelete(); // where they usually were
            $table->text('note')->nullable();
            $table->timestamps();
        });
        Schema::table('locations', fn (Blueprint $t) => $t->foreignId('place_id')->nullable()->constrained()->nullOnDelete());
        Schema::table('letters', function (Blueprint $t) {
            $t->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
            $t->foreignId('correspondent_place_id')->nullable()->constrained('places')->nullOnDelete();
            $t->foreignId('sent_from_id')->nullable()->constrained('places')->nullOnDelete();
        });

        $now = now();
        $places = []; // [subject][lowercased name] => id
        $place = function (int $subject, ?string $name, $lat = null, $lon = null, $modern = null) use (&$places, $now) {
            $name = trim((string) $name);
            if ($name === '') {
                return null;
            }
            $key = mb_strtolower($name);
            if ($id = $places[$subject][$key] ?? null) {
                if ($lat !== null && DB::table('places')->where('id', $id)->value('lat') === null) {
                    DB::table('places')->where('id', $id)->update(['lat' => $lat, 'lon' => $lon]);
                }

                return $id;
            }

            return $places[$subject][$key] = DB::table('places')->insertGetId(['subject_id' => $subject, 'name' => $name,
                'modern' => $modern, 'lat' => $lat, 'lon' => $lon, 'created_at' => $now, 'updated_at' => $now]);
        };
        foreach (DB::table('locations')->orderBy('id')->get() as $l) {
            DB::table('locations')->where('id', $l->id)->update(['place_id' => $place($l->subject_id, $l->place, $l->lat, $l->lon, $l->modern)]);
        }
        $people = [];
        foreach (DB::table('letters')->orderBy('id')->get() as $l) {
            $cp = $place($l->subject_id, $l->correspondent_place, $l->correspondent_lat, $l->correspondent_lon);
            $sf = $place($l->subject_id, $l->sent_from);
            $key = mb_strtolower(trim($l->correspondent));
            $pid = $people[$l->subject_id][$key] ??= DB::table('people')->insertGetId(['subject_id' => $l->subject_id,
                'name' => trim($l->correspondent), 'created_at' => $now, 'updated_at' => $now]);
            if ($cp) {
                DB::table('people')->where('id', $pid)->update(['place_id' => $cp]); // the latest letter's place wins
            }
            DB::table('letters')->where('id', $l->id)->update(['person_id' => $pid, 'correspondent_place_id' => $cp, 'sent_from_id' => $sf]);
        }
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $t) {
            $t->dropConstrainedForeignId('person_id');
            $t->dropConstrainedForeignId('correspondent_place_id');
            $t->dropConstrainedForeignId('sent_from_id');
        });
        Schema::table('locations', fn (Blueprint $t) => $t->dropConstrainedForeignId('place_id'));
        Schema::dropIfExists('people');
        Schema::dropIfExists('places');
    }
};
