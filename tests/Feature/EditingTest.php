<?php

use App\Models\Letter;
use App\Models\Location;
use App\Models\Publication;
use App\Models\Quote;
use App\Models\Subject;

beforeEach(function () {
    $this->s = $this->subject();
    $this->u = fn (string $path = '') => $this->at($this->s, $path);
});

it('creates each type with only a year', function (string $type, array $fields, string $class) {
    $this->get(($this->u)("/{$type}/new"))->assertOk();
    $this->post(($this->u)("/{$type}"), $fields)->assertRedirect()->assertSessionHasNoErrors();
    $e = $class::firstOrFail();
    expect($e->subject_id)->toBe($this->s->id)->and($e->month)->toBeNull();
})->with([
    'letter' => ['letters', ['year' => 1605, 'direction' => 'received', 'correspondent' => 'Fabricius'], Letter::class],
    'publication' => ['publications', ['year' => 1609, 'title' => 'Astronomia nova'], Publication::class],
    'quote' => ['quotes', ['year' => 1615, 'text' => 'Wine barrels.', 'source_full' => 'Knobloch, Eberhard. Nova Stereometria. 2018.', 'source_short' => 'Knobloch, Nova Stereometria, 18.'], Quote::class],
]);

it('creates a location with a range and a visit flag', function () {
    $this->post(($this->u)('/locations'), [
        'place' => 'Württemberg', 'lat' => '49.0661', 'lon' => '9.0007', 'label' => 'top', 'visit' => '1',
        'start_year' => 1620, 'start_month' => 9, 'end_year' => 1621, 'end_month' => 11,
    ])->assertSessionHasNoErrors();
    $l = Location::firstOrFail();
    expect($l->visit)->toBeTrue()->and($l->dateLabel())->toBe('Sep 1620 – Nov 1621');
});

it('requires a year and the type\'s own required fields', function () {
    $this->post(($this->u)('/letters'), ['direction' => 'sent'])->assertSessionHasErrors(['year', 'correspondent']);
    $this->post(($this->u)('/quotes'), ['year' => 1600, 'text' => 'x'])->assertSessionHasErrors(['source_full', 'source_short']);
    $this->post(($this->u)('/locations'), ['place' => 'X', 'lat' => 1, 'lon' => 1, 'label' => 'right', 'start_year' => 1600])->assertSessionHasErrors('end_year');
});

it('rejects a day without a month and impossible dates', function () {
    $this->post(($this->u)('/publications'), ['year' => 1609, 'day' => 3, 'title' => 'T'])->assertSessionHasErrors('year');
    $this->post(($this->u)('/publications'), ['year' => 1609, 'month' => 2, 'day' => 30, 'title' => 'T'])->assertSessionHasErrors('year');
    $this->post(($this->u)('/publications'), ['year' => 1609, 'month' => 13, 'title' => 'T'])->assertSessionHasErrors('month');
    expect(Publication::count())->toBe(0);
});

it('rejects a stay that ends before it starts, but allows one within a single year', function () {
    $base = ['place' => 'X', 'lat' => 1, 'lon' => 1, 'label' => 'right'];
    $this->post(($this->u)('/locations'), $base + ['start_year' => 1600, 'end_year' => 1599])->assertSessionHasErrors('end_year');
    $this->post(($this->u)('/locations'), $base + ['start_year' => 1627, 'end_year' => 1627])->assertSessionHasNoErrors();
});

it('edits and deletes entries', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium']);
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertOk()->assertSee('Mysterium');
    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1597, 'month' => 3, 'title' => 'Mysterium cosmographicum'])->assertSessionHasNoErrors();
    expect($p->fresh()->dateLabel())->toBe('Mar 1597');
    $this->delete(($this->u)("/publications/{$p->id}"))->assertRedirect(($this->u)('/edit'));
    expect(Publication::count())->toBe(0);
});

it('will not touch an entry through another subject\'s URL', function () {
    $other = $this->subject(['name' => 'Tycho Brahe']);
    $p = $other->publications()->create(['year' => 1588, 'title' => 'De mundi']);
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertNotFound();
    $this->delete(($this->u)("/publications/{$p->id}"))->assertNotFound();
    expect($p->fresh())->not->toBeNull();
});

it('renames and deletes timelines', function () {
    $this->put(($this->u)(), ['name' => 'J. Kepler', 'basemap' => 'osm', 'died_year' => 1630])->assertSessionHasNoErrors();
    expect($this->s->fresh()->name)->toBe('J. Kepler');

    $this->s->publications()->create(['year' => 1610, 'title' => 'Dissertatio']);
    $this->delete(($this->u)(), ['confirm' => 'nope'])->assertSessionHasErrors('confirm');
    $this->delete(($this->u)(), ['confirm' => 'delete'])->assertRedirect('/');
    expect(Subject::count())->toBe(0)->and(Publication::count())->toBe(0);
    $this->get(($this->u)())->assertNotFound();
});

it('shows edit links on the list and map pages', function () {
    $l = $this->s->letters()->create(['year' => 1600, 'direction' => 'sent', 'correspondent' => 'Brahe']);
    $this->get(($this->u)('/edit'))->assertSee(($this->u)("/letters/{$l->id}/edit"), false);
    $this->get(($this->u)())->assertSee('editUrls', false);
});

it('offers the label-free base maps and rejects unknown ones', function () {
    $this->get(($this->u)('/settings'))->assertOk()->assertSee('Plain: land and water, no names');
    $base = ['name' => 'Johannes Kepler'];
    $this->put(($this->u)(), $base + ['basemap' => 'plain'])->assertSessionHasNoErrors();
    expect($this->s->fresh()->basemap)->toBe('plain');
    $this->put(($this->u)(), $base + ['basemap' => 'google'])->assertSessionHasErrors('basemap');
});

it('sends you back to the form, with your input, when something is wrong', function () {
    $form = ($this->u)('/letters/new');
    $this->from($form)->post(($this->u)('/letters'), ['year' => 1613, 'day' => 30, 'correspondent' => 'Bernegger'])
        ->assertRedirect($form)->assertSessionHasErrors('year')->assertSessionHasInput('correspondent', 'Bernegger');
});

it('calls the editing page Edit, and still answers at its old address', function () {
    $this->get(($this->u)('/edit'))->assertOk()->assertSee('>Edit</a>', false)->assertDontSee('>List</a>', false)
        ->assertSee('+ Letter')->assertSee('+ Location');
    $this->get(($this->u)('/list'))->assertRedirect(($this->u)('/edit'))->assertStatus(301);
});

it('asks before deleting an entry', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium']);
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee("return confirm('Delete this publication for good?", false);
});

it('adds from the map with the year filled in, and goes back to the map at that date', function () {
    $this->s->locations()->create(['place' => 'Linz', 'lat' => 48.3, 'lon' => 14.3, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right']);
    $html = $this->get(($this->u)())->getContent();
    expect($html)->toContain('createUrls')->toContain('year=9999');

    $this->get(($this->u)('/letters/new?year=1613&from=map'))->assertOk()
        ->assertSee('value="1613"', false)->assertSee('name="from" value="map"', false);
    $this->post(($this->u)('/letters'), ['year' => 1613, 'month' => 10, 'direction' => 'sent', 'correspondent' => 'Bernegger', 'from' => 'map'])
        ->assertRedirectContains(($this->u)().'#1613.');

    $l = Letter::firstOrFail();
    $this->put(($this->u)("/letters/{$l->id}"), ['year' => 1613, 'month' => '', 'direction' => 'sent', 'correspondent' => 'M. Bernegger', 'from' => 'map'])
        ->assertRedirect(($this->u)().'#1613.001');
    $this->put(($this->u)("/letters/{$l->id}"), ['year' => 1613, 'direction' => 'sent', 'correspondent' => 'M. Bernegger'])
        ->assertRedirect(($this->u)("/edit#letters-{$l->id}"));
});

it('suggests what the timeline already has', function () {
    $this->s->letters()->create(['year' => 1613, 'direction' => 'sent', 'correspondent' => 'Matthias Bernegger']);
    $this->s->quotes()->create(['year' => 1613, 'text' => 'x', 'source_short' => 'Knobloch, Nova Stereometria, 18.', 'source_full' => 'Knobloch, Eberhard. Nova Stereometria. Paris, 2018.']);
    $this->s->locations()->create(['place' => 'Linz', 'modern' => 'Upper Austria', 'lat' => 48.3059, 'lon' => 14.2862, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right', 'source' => 'Knobloch, p. 18']);

    $this->get(($this->u)('/letters/new'))->assertSee('<option value="Matthias Bernegger">', false);
    $this->get(($this->u)('/quotes/new'))->assertSee('<option value="Knobloch, Nova Stereometria, 18.">', false)
        ->assertSee('Knobloch, Eberhard. Nova Stereometria. Paris, 2018.');
    $this->get(($this->u)('/locations/new'))->assertSee('<option value="Linz">', false)->assertSee('48.3059')
        ->assertSee('<option value="Knobloch, p. 18">', false)->assertSee('More options');
});

it('picks the month from a list', function () {
    $p = $this->s->publications()->create(['year' => 1609, 'month' => 9, 'title' => 'Astronomia nova']);
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('<option value="9" selected>September</option>', false);
});
