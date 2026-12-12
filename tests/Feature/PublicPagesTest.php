<?php

use App\Models\Location;

it('shows timelines to everyone', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $s->letters()->create(['year' => 1599, 'month' => 4, 'direction' => 'sent', 'correspondent' => 'Mästlin']);
    $s->quotes()->create(['year' => 1600, 'text' => 'He left Graz.', 'source_full' => 'Author, Book (Place, 2000).', 'source_short' => 'Author, Book, 3.']);

    $this->get('/')->assertOk()->assertSee('Johannes Kepler')->assertSee('1 letter');
    $this->get('/kepler')->assertOk()->assertSee('tl-data', false)->assertSee('Graz')->assertDontSee('editUrls":{', false);
    $this->get('/kepler/list')->assertOk()->assertSee('Apr 1599')->assertSee('To Mästlin')->assertSee('Author, Book, 3.')->assertDontSee('/edit');
});

it('gives the page decimal-year spans for every entry', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Linz', 'lat' => 48.3, 'lon' => 14.3, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right']);
    $s->publications()->create(['year' => 1619, 'title' => 'Harmonices mundi libri V', 'short_title' => 'Harmonice mundi']);
    $d = $s->fresh()->toTimeline();

    expect($d['tracks']['locations'][0])->toMatchArray(['a' => 1612.0, 'b' => 1627.0, 'place' => 'Linz'])
        ->and($d['tracks']['publications'][0])->toMatchArray(['a' => 1619.0, 'b' => 1620.0, 'title' => 'Harmonice mundi'])
        ->and($d['t0'])->toEqualWithDelta(1571.99, 0.01)
        ->and($d['t1'])->toBe(1627.0);
});

it('keeps editing pages behind sign-in', function () {
    $this->subject();
    $this->get('/kepler/letters/new')->assertRedirect('/login');
    $this->post('/kepler/letters', ['year' => 1600])->assertRedirect('/login');
    $this->get('/subjects/new')->assertRedirect('/login');
    $this->get('/kepler/edit')->assertRedirect('/login');
});

it('404s for unknown subjects and types', function () {
    $this->subject();
    $this->get('/nobody')->assertNotFound();
    $this->actingAs($this->editor())->get('/kepler/diaries/new')->assertNotFound();
});
