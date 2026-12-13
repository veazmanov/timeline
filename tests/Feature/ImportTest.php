<?php

use App\Models\Subject;

it('imports the Kepler file from the old app, at a new private link', function () {
    $this->artisan('timeline:import', ['file' => database_path('data/kepler.yaml'), '--name' => 'Johannes Kepler'])
        ->expectsOutputToContain('Private link: ')
        ->assertSuccessful();

    $k = Subject::firstOrFail();
    expect($k->name)->toBe('Johannes Kepler')
        ->and($k->code)->toHaveLength(10)
        ->and($k->basemap)->toBe('natural')
        ->and($k->born()->label())->toBe('27 Dec 1571')
        ->and($k->locations)->toHaveCount(13);

    // Regensburg had no "from"; it starts where Sagan ended.
    expect($k->locations->firstWhere('place', 'Regensburg')->dateLabel())->toBe('8 Oct 1630 – 15 Nov 1630')
        ->and($k->locations->firstWhere('place', 'Württemberg')->visit)->toBeTrue();

    // Importing again makes a second, separate timeline.
    $this->artisan('timeline:import', ['file' => database_path('data/kepler.yaml')])->assertSuccessful();
    expect(Subject::count())->toBe(2);
});

it('seeds Kepler with his death date', function () {
    $this->seed();
    expect(Subject::firstOrFail()->lifespan())->toBe('1571–1630');
});
