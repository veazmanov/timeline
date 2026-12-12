<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Every date is split into year (required), month and day (optional),
// so "1613", "1613-10" and "1613-10-30" are all valid and stay as precise as the source.
return new class extends Migration
{
    private function date(Blueprint $table, string $prefix = '', bool $required = true): void
    {
        $p = $prefix === '' ? '' : $prefix.'_';
        $required ? $table->smallInteger($p.'year') : $table->smallInteger($p.'year')->nullable();
        $table->unsignedTinyInteger($p.'month')->nullable();
        $table->unsignedTinyInteger($p.'day')->nullable();
    }

    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $this->date($table, 'born', false);
            $this->date($table, 'died', false);
            $table->string('basemap')->default('osm');
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('place');
            $table->string('modern')->nullable();          // where it is today
            $table->decimal('lat', 9, 6);
            $table->decimal('lon', 9, 6);
            $this->date($table, 'start');
            $this->date($table, 'end');
            $table->boolean('visit')->default(false);       // a trip that overrides the home base
            $table->string('label')->default('right');      // side of the dot for the place name
            $table->text('note')->nullable();
            $table->text('source')->nullable();
            $table->timestamps();
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $this->date($table);
            $table->string('direction')->default('sent');  // sent by the subject, or received
            $table->string('correspondent');
            $table->text('summary')->nullable();
            $table->string('reference')->nullable();        // e.g. edition and letter number
            $table->string('url')->nullable();
            $table->timestamps();
        });

        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $this->date($table);
            $table->string('title');
            $table->string('short_title')->nullable();
            $table->text('note')->nullable();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $this->date($table);                            // the moment in the subject's life the quote is about
            $table->text('text');
            $table->text('source_full');                    // full bibliographic reference
            $table->string('source_short');                 // Chicago shortened form, e.g. Knobloch, Nova Stereometria, 17.
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['quotes', 'publications', 'letters', 'locations', 'subjects'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
