<?php

use App\Models\Letter;
use App\Models\Location;
use App\Models\Publication;
use App\Models\Quote;
use App\Models\Subject;

beforeEach(function () {
    $this->s = $this->subject();
    $this->actingAs($this->editor());
});

it('creates each type with only a year', function (string $type, array $fields, string $class) {
    $this->get("/kepler/{$type}/new")->assertOk();
    $this->post("/kepler/{$type}", $fields)->assertRedirect()->assertSessionHasNoErrors();
    $e = $class::firstOrFail();
    expect($e->subject_id)->toBe($this->s->id)->and($e->month)->toBeNull();
})->with([
    'letter' => ['letters', ['year' => 1605, 'direction' => 'received', 'correspondent' => 'Fabricius'], Letter::class],
    'publication' => ['publications', ['year' => 1609, 'title' => 'Astronomia nova'], Publication::class],
    'quote' => ['quotes', ['year' => 1615, 'text' => 'Wine barrels.', 'source_full' => 'Knobloch, Eberhard. Nova Stereometria. 2018.', 'source_short' => 'Knobloch, Nova Stereometria, 18.'], Quote::class],
]);

it('creates a location with a range and a visit flag', function () {
    $this->post('/kepler/locations', [
        'place' => 'Württemberg', 'lat' => '49.0661', 'lon' => '9.0007', 'label' => 'top', 'visit' => '1',
        'start_year' => 1620, 'start_month' => 9, 'end_year' => 1621, 'end_month' => 11,
    ])->assertSessionHasNoErrors();
    $l = Location::firstOrFail();
    expect($l->visit)->toBeTrue()->and($l->dateLabel())->toBe('Sep 1620 – Nov 1621');
});

it('requires a year and the type\'s own required fields', function () {
    $this->post('/kepler/letters', ['direction' => 'sent'])->assertSessionHasErrors(['year', 'correspondent']);
    $this->post('/kepler/quotes', ['year' => 1600, 'text' => 'x'])->assertSessionHasErrors(['source_full', 'source_short']);
    $this->post('/kepler/locations', ['place' => 'X', 'lat' => 1, 'lon' => 1, 'label' => 'right', 'start_year' => 1600])->assertSessionHasErrors('end_year');
});

it('rejects a day without a month and impossible dates', function () {
    $this->post('/kepler/publications', ['year' => 1609, 'day' => 3, 'title' => 'T'])->assertSessionHasErrors('year');
    $this->post('/kepler/publications', ['year' => 1609, 'month' => 2, 'day' => 30, 'title' => 'T'])->assertSessionHasErrors('year');
    $this->post('/kepler/publications', ['year' => 1609, 'month' => 13, 'title' => 'T'])->assertSessionHasErrors('month');
    expect(Publication::count())->toBe(0);
});

it('rejects a stay that ends before it starts, but allows one within a single year', function () {
    $base = ['place' => 'X', 'lat' => 1, 'lon' => 1, 'label' => 'right'];
    $this->post('/kepler/locations', $base + ['start_year' => 1600, 'end_year' => 1599])->assertSessionHasErrors('end_year');
    $this->post('/kepler/locations', $base + ['start_year' => 1627, 'end_year' => 1627])->assertSessionHasNoErrors();
});

it('edits and deletes entries', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium']);
    $this->get("/kepler/publications/{$p->id}/edit")->assertOk()->assertSee('Mysterium');
    $this->put("/kepler/publications/{$p->id}", ['year' => 1597, 'month' => 3, 'title' => 'Mysterium cosmographicum'])->assertSessionHasNoErrors();
    expect($p->fresh()->dateLabel())->toBe('Mar 1597');
    $this->delete("/kepler/publications/{$p->id}")->assertRedirect('/kepler/list');
    expect(Publication::count())->toBe(0);
});

it('will not touch an entry through another subject\'s URL', function () {
    $other = $this->subject(['slug' => 'brahe', 'name' => 'Tycho Brahe']);
    $p = $other->publications()->create(['year' => 1588, 'title' => 'De mundi']);
    $this->get("/kepler/publications/{$p->id}/edit")->assertNotFound();
    $this->delete("/kepler/publications/{$p->id}")->assertNotFound();
    expect($p->fresh())->not->toBeNull();
});

it('creates, renames and deletes subjects', function () {
    $this->post('/subjects', ['slug' => 'galileo', 'name' => 'Galileo Galilei', 'basemap' => 'topo', 'born_year' => 1564, 'died_year' => 1642])
        ->assertRedirect('/galileo');
    $this->post('/subjects', ['slug' => 'login', 'name' => 'X', 'basemap' => 'osm'])->assertSessionHasErrors('slug');
    $this->post('/subjects', ['slug' => 'kepler', 'name' => 'X', 'basemap' => 'osm'])->assertSessionHasErrors('slug');

    $g = Subject::where('slug', 'galileo')->first();
    $g->publications()->create(['year' => 1610, 'title' => 'Sidereus nuncius']);
    $this->delete('/galileo', ['confirm' => 'nope'])->assertSessionHasErrors('confirm');
    $this->delete('/galileo', ['confirm' => 'galileo'])->assertRedirect('/');
    expect(Subject::where('slug', 'galileo')->exists())->toBeFalse()->and(Publication::count())->toBe(0);
});

it('shows edit links on the list and map pages when signed in', function () {
    $l = $this->s->letters()->create(['year' => 1600, 'direction' => 'sent', 'correspondent' => 'Brahe']);
    $this->get('/kepler/list')->assertSee("/kepler/letters/{$l->id}/edit", false);
    $this->get('/kepler')->assertSee('editUrls', false);
});

it('offers the label-free base maps and rejects unknown ones', function () {
    $this->get('/kepler/edit')->assertOk()->assertSee('Plain: land and water, no names');
    $base = ['slug' => 'kepler', 'name' => 'Johannes Kepler'];
    $this->put('/kepler', $base + ['basemap' => 'plain'])->assertSessionHasNoErrors();
    expect($this->s->fresh()->basemap)->toBe('plain');
    $this->put('/kepler', $base + ['basemap' => 'google'])->assertSessionHasErrors('basemap');
});
