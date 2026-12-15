<?php

use App\Models\BookPart;
use App\Models\Change;
use App\Models\LifeEvent;
use App\Models\Location;

it('records major life events, with private notes', function () {
    $this->s->locations()->create(['place' => 'Prague', 'lat' => 50.09, 'lon' => 14.42, 'start_year' => 1600, 'end_year' => 1612, 'label' => 'right']);
    $this->get(($this->u)('/events/new?year=1611'))->assertOk()->assertSee('What happened');
    $this->post(($this->u)('/events'), ['year' => 1611, 'month' => 7, 'day' => 3, 'title' => 'Barbara dies', 'note' => 'Of typhus, brought by the soldiers.'])
        ->assertSessionHasNoErrors();

    $e = LifeEvent::firstOrFail();
    expect($e->dateLabel())->toBe('3 Jul 1611')->and($e->subject_id)->toBe($this->s->id);
    $this->get(($this->u)('/edit'))->assertSee('+ Event')->assertSee('Barbara dies')->assertSee('Of typhus');

    $data = $this->s->fresh()->toTimeline();
    expect($data['tracks']['events'][0])->toMatchArray(['title' => 'Barbara dies', 'when' => '3 Jul 1611', 'note' => 'Of typhus, brought by the soldiers.']);
    $this->post(($this->u)('/events'), ['year' => 1611])->assertSessionHasErrors('title');
});

it('gives a place pictures, shown on the map while he is there', function () {
    $this->post(($this->u)('/locations'), ['place_id' => 'new', 'place' => 'Tübingen', 'lat' => 48.52, 'lon' => 9.06,
        'start_year' => 1589, 'end_year' => 1594, 'caption' => 'Student at the Stift', 'label' => 'right',
        'image_links' => 'https://drive.vjbe.net/maestlin.webp Michael Mästlin, his teacher', 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])->assertSessionHasNoErrors();
    $l = $this->s->locations()->first();
    expect($l->images->pluck('caption')->all())->toBe(['Michael Mästlin, his teacher']);
    $d = collect($this->s->fresh()->toTimeline()['tracks']['locations'])->first();
    expect($d['images'][0]['url'])->toBe('https://drive.vjbe.net/maestlin.webp');
    $this->get(($this->u)('/locations/'.$l->id.'/edit'))->assertSee('maestlin.webp', false);
    $this->get(($this->u)())->assertSee('id="place-pics"', false);
});

it('gives a place things to show, each with its own pictures', function () {
    $this->post(($this->u)('/locations'), ['place_id' => 'new', 'place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44,
        'start_year' => 1594, 'end_year' => 1600, 'label' => 'right',
        'parts' => [['key' => 'new:a', 'heading' => 'His calendar for 1595', 'caption' => 'The cold winter he foretold'], ['key' => 'new:b', 'heading' => 'The Stiftsschule']],
        'image_links' => "https://drive.vjbe.net/cal1.webp January\nhttps://drive.vjbe.net/cal2.webp February", 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons', 'image_links_part' => 'new:a',
    ])->assertSessionHasNoErrors();
    $l = $this->s->locations()->first();
    expect($l->parts->pluck('heading')->all())->toBe(['His calendar for 1595', 'The Stiftsschule'])
        ->and($l->images->pluck('part_id')->unique()->all())->toBe([$l->parts->first()->id]);
    $d = collect($this->s->fresh()->toTimeline()['tracks']['locations'])->first();
    expect($d['parts'][0])->toMatchArray(['heading' => 'His calendar for 1595', 'caption' => 'The cold winter he foretold'])
        ->and($d['images'][1]['part'])->toBe($l->parts->first()->id);
    $this->get(($this->u)('/locations/'.$l->id.'/edit'))->assertSee('Things to show here')->assertSee('— the place itself —')->assertSee('His calendar for 1595');

    // a book's part with the same id doesn't touch the place's pictures when it goes
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'M']);
    BookPart::forceCreate(['id' => $l->parts->first()->id, 'publication_id' => $p->id, 'heading' => 'x'])->delete();
    expect($l->images()->whereNotNull('part_id')->count())->toBe(2);
});

it('has weddings: a life event with two names, shown as an invitation', function () {
    $this->get(($this->u)('/edit'))->assertSee('+ Wedding')->assertSee('kind=wedding', false);
    $this->get(($this->u)('/events/new?kind=wedding'))->assertOk()->assertSee('name="name_1" type="text" value="'.e($this->s->name).'"', false)
        ->assertSee('data-kind=""  hidden disabled ', false);
    $this->get(($this->u)('/events/new'))->assertSee('data-kind="wedding"  hidden disabled ', false);

    $this->post(($this->u)('/events'), ['year' => 1613, 'kind' => 'wedding', 'name_1' => 'Johannes Kepler'])->assertSessionHasErrors('name_2')->assertSessionDoesntHaveErrors('title');
    $this->post(($this->u)('/events'), ['year' => 1613, 'month' => 10, 'day' => 30, 'kind' => 'wedding', 'name_1' => 'Johannes Kepler',
        'name_2' => 'Susanna Reuttinger', 'place' => 'Eferding', 'present' => '1'])->assertSessionHasNoErrors();
    $w = $this->s->events()->sole();
    expect($w->title)->toBe('Wedding of Johannes Kepler and Susanna Reuttinger');
    expect($this->s->fresh()->toTimeline()['tracks']['events'][0])->toMatchArray(['kind' => 'wedding', 'name1' => 'Johannes Kepler',
        'name2' => 'Susanna Reuttinger', 'place' => 'Eferding', 'when' => '30 Oct 1613']);
    $this->get(($this->u)('/edit'))->assertSee('💍')->assertSee('Wedding of Johannes Kepler and Susanna Reuttinger')->assertSee('Eferding');
    $this->get(($this->u)('/download.txt'))->assertSee('Wedding of Johannes Kepler and Susanna Reuttinger')->assertSee('Place: Eferding');

    // turned into an ordinary event it loses the names; History brings them back, and restores a deleted one whole
    $this->put(($this->u)('/events/'.$w->id), ['year' => 1613, 'kind' => '', 'title' => 'Marries Susanna'])->assertSessionHasNoErrors();
    expect($w->fresh()->only(['kind', 'name_1', 'place', 'title']))->toBe(['kind' => null, 'name_1' => null, 'place' => null, 'title' => 'Marries Susanna']);
    $undo = fn (string $action) => $this->post(($this->u)('/history/'.Change::where('action', $action)->latest('id')->first()->id.'/undo'))->assertRedirect();
    $undo('updated');
    expect($w->fresh()->only(['kind', 'name_2', 'place']))->toBe(['kind' => 'wedding', 'name_2' => 'Susanna Reuttinger', 'place' => 'Eferding']);
    $this->delete(($this->u)('/events/'.$w->id));
    $undo('deleted');
    expect($w->fresh()->only(['kind', 'name_2', 'place']))->toBe(['kind' => 'wedding', 'name_2' => 'Susanna Reuttinger', 'place' => 'Eferding']);

    // a date that isn't certain: on the invitation, in the lists, History and the download
    $this->get(($this->u)('/events/'.$w->id.'/edit'))->assertSee('name="circa" value="1"', false);
    $this->put(($this->u)('/events/'.$w->id), ['year' => 1613, 'month' => 4, 'day' => '', 'circa' => '1', 'kind' => 'wedding', 'name_1' => 'Johannes Kepler', 'name_2' => 'Susanna Reuttinger', 'present' => '1'])->assertSessionHasNoErrors();
    expect($this->s->fresh()->toTimeline()['tracks']['events'][0]['when'])->toBe('c. Apr 1613');
    $this->get(($this->u)('/events/'.$w->id.'/edit'))->assertSee('name="circa" value="1" checked', false);
    foreach (['/edit', '/history', '/download.txt'] as $page) {
        $this->get(($this->u)($page))->assertSee('c. Apr 1613');
    }

    // other events still need to say what happened; a suggestions file can have weddings too
    $this->post(($this->u)('/events'), ['year' => 1611])->assertSessionHasErrors('title');
    $this->post(($this->u)('/suggestions'), ['json' => json_encode([['type' => 'wedding', 'date' => 'c. 1597-04-27', 'name_1' => 'Johannes Kepler', 'name_2' => 'Barbara Müller']])]);
    expect(LifeEvent::withSuggestions()->where('suggested', true)->sole())->title->toBe('Wedding of Johannes Kepler and Barbara Müller')->dateLabel()->toBe('c. 27 Apr 1597');
});

it('has places and events elsewhere: in the story, but not where the person was', function () {
    $home = $this->s->locations()->create(['place' => 'Leonberg', 'lat' => 48.8, 'lon' => 9.01, 'start_year' => 1576, 'end_year' => 1577, 'label' => 'right']);
    $this->get(($this->u)('/locations/new'))->assertSee('name="elsewhere" value="1"', false)->assertSee('Meanwhile at');
    $this->post(($this->u)('/locations'), ['place' => 'Hven', 'lat' => 55.9, 'lon' => 12.7, 'start_year' => 1577, 'end_year' => 1577, 'label' => 'right',
        'elsewhere' => '1', 'visit' => '1', 'caption' => 'Tycho Brahe sees the comet', 'from' => 'map'])->assertSessionHasNoErrors()
        ->assertRedirectContains('#locations'.($home->id + 1));
    $hven = $this->s->locations()->where('place', 'Hven')->sole();
    expect($hven)->elsewhere->toBeTrue()->visit->toBeFalse()->dateLabel()->toBe('1577'); // one year, once
    expect(collect($this->s->fresh()->toTimeline()['tracks']['locations'])->pluck('elsewhere', 'place')->all())->toBe(['Leonberg' => false, 'Hven' => true]);
    $this->get(($this->u)('/edit'))->assertSee('(elsewhere)');
    $this->get(($this->u)('/download.txt'))->assertSee('1577 · Location: Hven (elsewhere)');
    // never folded in with a stay of the same dates, nor taken for where the person was in a form's preview
    $home->update(['start_year' => 1577]);
    expect($this->s->fresh()->listing()->count())->toBe(2);
    $this->get(($this->u)('/letters/new'))->assertSee('"stays":[{"y0":1577,"y1":1577,"place":"Leonberg"}]', false);

    // unticked it's a stay again; History notes it and puts it back
    $this->put(($this->u)('/locations/'.$hven->id), ['place_id' => $hven->place_id, 'start_year' => 1577, 'end_year' => 1577, 'label' => 'right', 'caption' => 'Tycho Brahe sees the comet']);
    expect($hven->fresh()->elsewhere)->toBeFalse();
    $c = Change::where('action', 'updated')->latest('id')->first();
    expect($c->fields)->toBe(['elsewhere']);
    $this->post(($this->u)('/history/'.$c->id.'/undo'));
    expect($hven->fresh()->elsewhere)->toBeTrue();

    $this->post(($this->u)('/events'), ['year' => 1577, 'title' => 'A comet over Europe', 'elsewhere' => '1', 'present' => '1'])->assertSessionHasNoErrors();
    expect($this->s->fresh()->toTimeline()['tracks']['events'][0]['elsewhere'])->toBeTrue();
    $this->get(($this->u)('/download.txt'))->assertSee('A comet over Europe (elsewhere)');
    $this->post(($this->u)('/suggestions'), ['json' => json_encode([['type' => 'location', 'from' => '1600', 'place' => 'Benátky', 'lat' => 50.3, 'lon' => 14.8, 'elsewhere' => true]])]);
    expect(Location::withSuggestions()->where('suggested', true)->sole()->elsewhere)->toBeTrue();
});

it('shows more of the map around a place when asked', function () {
    $at = fn (array $over = []) => $over + ['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right'];
    $this->post(($this->u)('/locations'), $at())->assertSessionHasNoErrors();
    $graz = $this->s->locations()->sole();
    expect($this->s->fresh()->toTimeline()['tracks']['locations'][0]['zoomOut'])->toBe(0);
    $this->put(($this->u)('/locations/'.$graz->id), $at(['place_id' => $graz->place_id, 'zoom_out' => '3']))->assertSessionHasErrors('zoom_out');
    $this->put(($this->u)('/locations/'.$graz->id), $at(['place_id' => $graz->place_id, 'zoom_out' => '1']))->assertSessionHasNoErrors();
    expect($this->s->fresh()->toTimeline()['tracks']['locations'][0]['zoomOut'])->toBe(1);
    $this->get(($this->u)('/locations/'.$graz->id.'/edit'))->assertSee('<option value="1" selected>wider', false);
});

it('widens Graz on Kepler\'s timeline when the setting arrives, and nothing else', function () {
    $m = require database_path('migrations/2026_12_14_000028_location_zoom_out.php');
    $row = ['lat' => 47, 'lon' => 15, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right'];
    $kepler = $this->subject(['name' => 'Johannes Kepler']);
    $other = $this->subject(['name' => 'Galileo']);
    $ids = [$kepler->locations()->create(['place' => 'Graz'] + $row)->id, $kepler->locations()->create(['place' => 'Linz'] + $row)->id, $other->locations()->create(['place' => 'Graz'] + $row)->id];
    $m->down();
    $m->up();
    expect(Location::whereKey($ids)->orderBy('id')->pluck('zoom_out')->all())->toBe([1, 0, 0]);
});
