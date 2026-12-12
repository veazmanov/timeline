<?php

use App\Models\Subject;

it('imports the Kepler file from the old app', function () {
    $this->artisan('timeline:import', ['file' => database_path('data/kepler.yaml'), '--slug' => 'kepler', '--name' => 'Johannes Kepler'])
        ->assertSuccessful();

    $k = Subject::where('slug', 'kepler')->firstOrFail();
    expect($k->name)->toBe('Johannes Kepler')
        ->and($k->born()->label())->toBe('27 Dec 1571')
        ->and($k->locations)->toHaveCount(13);

    // Regensburg had no "from"; it starts where Sagan ended.
    $r = $k->locations->firstWhere('place', 'Regensburg');
    expect($r->dateLabel())->toBe('8 Oct 1630 – 15 Nov 1630');
    expect($k->locations->firstWhere('place', 'Württemberg')->visit)->toBeTrue();

    $this->artisan('timeline:import', ['file' => database_path('data/kepler.yaml'), '--slug' => 'kepler'])->assertFailed();
    $this->artisan('timeline:import', ['file' => database_path('data/kepler.yaml'), '--slug' => 'kepler', '--replace' => true])->assertSuccessful();
    expect(Subject::count())->toBe(1);
});
