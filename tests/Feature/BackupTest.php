<?php

use Illuminate\Support\Facades\File;

it('backs up the database and photos into a dated folder, and keeps only recent days', function () {
    // VACUUM INTO also copies the in-memory test database to a real file, but not inside a transaction,
    // so close the one each test runs in (and tidy up by hand at the end).
    $s = $this->subject(['name' => 'Tycho Brahe']);
    while (DB::transactionLevel() > 0) {
        DB::commit();
    }

    File::ensureDirectoryExists(storage_path('app/private/images/'.$s->id));
    File::put(storage_path('app/private/images/'.$s->id.'/x.jpg'), 'jpeg');

    $root = sys_get_temp_dir().'/timeline-backups-'.uniqid();
    File::ensureDirectoryExists("{$root}/2000-01-01");
    File::ensureDirectoryExists("{$root}/keep-me");

    $this->artisan('timeline:backup', ['dir' => $root, '--keep' => 7])->assertSuccessful();

    $today = "{$root}/".now()->format('Y-m-d');
    expect(File::exists("{$today}/database.sqlite"))->toBeTrue()
        ->and(File::exists("{$today}/images/{$s->id}/x.jpg"))->toBeTrue()
        ->and(File::isDirectory("{$root}/2000-01-01"))->toBeFalse()
        ->and(File::isDirectory("{$root}/keep-me"))->toBeTrue();

    $copy = new PDO("sqlite:{$today}/database.sqlite");
    expect($copy->query('select name from subjects')->fetchColumn())->toBe('Tycho Brahe');

    // a second run on the same day replaces that day's copy
    $this->artisan('timeline:backup', ['dir' => $root])->assertSuccessful();

    File::deleteDirectory($root);
    File::deleteDirectory(storage_path('app/private/images/'.$s->id));
    $s->delete();
});
