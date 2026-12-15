<?php

use App\Models\Letter;
use App\Models\Location;
use App\Models\Person;
use App\Models\Place;
use App\Models\Publication;
use App\Models\Quote;
use App\Models\Subject;

it('creates each type with only a year', function (string $type, array $fields, string $class) {
    $this->get(($this->u)("/{$type}/new"))->assertOk();
    $this->post(($this->u)("/{$type}"), $fields)->assertRedirect()->assertSessionHasNoErrors();
    $e = $class::firstOrFail();
    expect($e->subject_id)->toBe($this->s->id)->and($e->month)->toBeNull();
})->with([
    'letter' => ['letters', ['year' => 1605, 'direction' => 'received', 'correspondent' => 'Fabricius'], Letter::class],
    'publication' => ['publications', ['year' => 1609, 'title' => 'Astronomia nova'], Publication::class],
    'quote' => ['quotes', ['year' => 1615, 'text' => 'Wine barrels.', 'source_id' => 'new', 'source_short' => 'Knobloch, *Nova Stereometria*', 'source_full' => 'Knobloch, Eberhard. Nova Stereometria. 2018.', 'source_locator' => '18'], Quote::class],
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
    $this->post(($this->u)('/quotes'), ['year' => 1600, 'text' => 'x'])->assertSessionHasErrors(['source_id']);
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

it('has edit links on the edit link (cards in Edit, the edit button in Present), never on the view-only link', function () {
    $this->s->locations()->create(['place' => 'Prague', 'lat' => 50.1, 'lon' => 14.4, 'start_year' => 1600, 'end_year' => 1612, 'label' => 'right']);
    $l = $this->s->letters()->create(['year' => 1600, 'direction' => 'sent', 'correspondent' => 'Brahe']);
    $this->get(($this->u)('/edit'))->assertSee(($this->u)("/letters/{$l->id}/edit"), false);
    expect($this->get(($this->u)('/map'))->getContent())->toContain('"editing":true')->toContain('letters\\/0\\/edit');
    expect($this->get(($this->u)())->getContent())->toContain('"editing":false')->toContain('letters\\/0\\/edit?from=present');
    expect($this->get('/v/'.$this->s->view_code)->getContent())->toContain('"editUrls":null');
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
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee("return confirm('Delete this publication? You can restore it from History.", false);
});

it('adds from the map with the year filled in, and goes back to the map at that date', function () {
    $this->s->locations()->create(['place' => 'Linz', 'lat' => 48.3, 'lon' => 14.3, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right']);
    expect($this->get(($this->u)())->getContent())->toContain('"createUrls":null');       // Present: no add links
    expect($this->get(($this->u)('/map'))->getContent())->toContain('year=9999');          // Edit map: add links

    $this->get(($this->u)('/letters/new?year=1613&from=map'))->assertOk()
        ->assertSee('value="1613"', false)->assertSee('name="from" value="map"', false);
    $this->post(($this->u)('/letters'), ['year' => 1613, 'month' => 10, 'direction' => 'sent', 'correspondent' => 'Bernegger', 'from' => 'map'])
        ->assertRedirectContains(($this->u)('/map').'#1613.');

    $l = Letter::firstOrFail();
    $this->put(($this->u)("/letters/{$l->id}"), ['year' => 1613, 'month' => '', 'direction' => 'sent', 'correspondent' => 'M. Bernegger', 'from' => 'map'])
        ->assertRedirect(($this->u)('/map').'#1613.001');
    $this->put(($this->u)("/letters/{$l->id}"), ['year' => 1613, 'direction' => 'sent', 'correspondent' => 'M. Bernegger'])
        ->assertRedirect(($this->u)("/edit#letters-{$l->id}"));
});

it('suggests what the timeline already has', function () {
    $this->s->letters()->create(['year' => 1613, 'direction' => 'sent', 'correspondent' => 'Matthias Bernegger']);
    $this->s->quotes()->create(['year' => 1613, 'text' => 'x'] + $this->cites($this->s, 'Knobloch, Nova Stereometria, 18.', 'Knobloch, Eberhard. Nova Stereometria. Paris, 2018.'));
    $this->s->locations()->create(['place' => 'Linz', 'modern' => 'Upper Austria', 'lat' => 48.3059, 'lon' => 14.2862, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right'] + $this->cites($this->s, 'Knobloch, p. 18'));

    $bernegger = Person::where('name', 'Matthias Bernegger')->sole();
    $this->get(($this->u)('/letters/new'))->assertSee('<option value="'.$bernegger->id.'" >Matthias Bernegger</option>', false);
    // one shared list of references: the quote's work and the place's work both appear in every form
    foreach (['/quotes/new', '/locations/new', '/letters/new', '/events/new', '/publications/new'] as $form) {
        $this->get(($this->u)($form))->assertSeeInOrder(['name="source_id"', 'Knobloch</option>', 'Knobloch, Nova Stereometria</option>', 'New reference'], false);
    }
    $linz = Place::where('name', 'Linz')->sole();
    expect($linz->lat)->toBe(48.3059)->and($linz->modern)->toBe('Upper Austria');
    $this->get(($this->u)('/locations/new'))->assertSee('>Linz — Upper Austria</option>', false)->assertSee('More options');
});

it('picks the month from a list', function () {
    $p = $this->s->publications()->create(['year' => 1609, 'month' => 9, 'title' => 'Astronomia nova']);
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('<option value="9" selected>September</option>', false);
});

it('has a Present | Edit switch; no page shows the name and subtitle as a heading, and Present hides the editing links', function () {
    $this->s->update(['subtitle' => 'after Knobloch']);
    $this->s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $this->get(($this->u)())->assertOk()->assertSeeInOrder([route('subjects.view', $this->s->view_code), 'target="_blank"', '>Present ↗</a>', '>Edit</a>'], false)
        ->assertDontSee('after Knobloch')->assertDontSee('>Edit Timeline</a>', false);
    $this->get(($this->u)('/map'))->assertOk()->assertDontSee('after Knobloch')->assertSee('>Edit Timeline</a>', false);
    $this->get(($this->u)('/edit'))->assertOk()->assertDontSee('after Knobloch');
});

it('renders every entry form', function (string $type) {
    $this->get(($this->u)("/{$type}/new"))->assertOk();
})->with(['locations', 'events', 'letters', 'publications', 'quotes']);

it('uses the secondary lit setting in Present and offers a switch only in Edit', function () {
    $this->s->locations()->create(['place' => 'Prague', 'lat' => 50.09, 'lon' => 14.42, 'start_year' => 1600, 'end_year' => 1612, 'label' => 'right']);
    $this->get(($this->u)())->assertDontSee('id="quotes-on"', false)->assertSee('"presentQuotes":false', false)->assertSee('id="fold"', false); // off by default
    $this->get(($this->u)('/map'))->assertSee('id="quotes-on"', false)->assertSee('"presentQuotes":false', false);
    $this->get('/v/'.$this->s->view_code)->assertDontSee('id="quotes-on"', false)->assertSee('"presentQuotes":false', false);
    $this->postJson(($this->u)('/present-quotes'), ['on' => false])->assertNotFound(); // no longer saved for everyone from the bar

    $this->s->update(['present_quotes' => true]);
    $this->get(($this->u)())->assertSee('"presentQuotes":true', false);
});

it('has public captions and an "in the presentation" tick box; new letters start out of it', function () {
    $this->get(($this->u)('/letters/new'))->assertSee('name="caption"', false)->assertDontSee('name="present" value="1" checked', false);
    $this->get(($this->u)('/events/new'))->assertSee('name="present" value="1" checked', false);

    $this->post(($this->u)('/letters'), ['year' => 1613, 'direction' => 'sent', 'correspondent' => 'Bernegger',
        'caption' => 'Invites Bernegger to the wedding', 'present' => '0'])->assertSessionHasNoErrors();
    $this->post(($this->u)('/events'), ['year' => 1611, 'title' => 'Barbara dies', 'present' => '1'])->assertSessionHasNoErrors();
    $l = Letter::firstOrFail();
    expect($l->present)->toBeFalse()->and($l->caption)->toBe('Invites Bernegger to the wedding');

    $data = $this->s->fresh()->toTimeline();
    expect($data['tracks']['letters'][0])->toMatchArray(['present' => false, 'caption' => 'Invites Bernegger to the wedding'])
        ->and($data['tracks']['events'][0]['present'])->toBeTrue()
        ->and($data['tracks']['locations'])->toBe([]);

    // the quick tick box on the Entries page
    $this->get(($this->u)('/edit'))->assertSee('in the presentation')->assertSee('Invites Bernegger to the wedding');
    $this->postJson(($this->u)("/letters/{$l->id}/present"), ['on' => true])->assertOk()->assertJson(['present' => true]);
    expect($l->fresh()->present)->toBeTrue();
    $loc = $this->s->locations()->create(['place' => 'Linz', 'lat' => 48.3, 'lon' => 14.3, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right']);
    $this->postJson(($this->u)("/locations/{$loc->id}/present"), ['on' => false])->assertNotFound(); // places are always in
});

it('calls quotes secondary literature', function () {
    $this->get(($this->u)('/edit'))->assertSee('+ Secondary lit')->assertSee('secondary lit</label>', false);
    $this->get(($this->u)('/quotes/new'))->assertSee('Passage');
    $this->s->quotes()->create(['year' => 1600, 'text' => 'x'] + $this->cites($this->s, 'Caspar, 50.'));
    $this->get(($this->u)('/download.txt'))->assertSee('Secondary lit: Caspar, 50');
});

it('offers to add an entry between two others, dated like the one above', function () {
    $this->s->events()->create(['year' => 1613, 'month' => 10, 'day' => 30, 'title' => 'Marries Susanna']);
    $html = $this->get($this->at($this->s, '/edit'))->assertOk()->getContent();
    expect($html)->toContain('class="gap"')
        ->toContain(e($this->at($this->s, '/letters/new?year=1613&month=10&day=30')))
        ->toContain(e($this->at($this->s, '/quotes/new?year=1613&month=10&day=30')));
    $this->get($this->at($this->s, '/letters/new?year=1613&month=10&day=30'))
        ->assertSee('name="year" type="number" min="-3000" max="3000" value="1613"', false)
        ->assertSee('<option value="10" selected>October</option>', false)->assertSee('value="30" class="md"', false);
    $this->get($this->at($this->s, '/locations/new?year=1613&month=10'))->assertOk();
});

it('orders entries within their own dates by dragging, as Present will show them', function () {
    $a = $this->s->events()->create(['year' => 1613, 'title' => 'A']);
    $b = $this->s->letters()->create(['year' => 1613, 'direction' => 'sent', 'correspondent' => 'B']);
    $c = $this->s->quotes()->create(['year' => 1613, 'text' => 'C'] + $this->cites($this->s, 'X, Y, 1.', 'X, Y.'));
    $d = $this->s->events()->create(['year' => 1614, 'title' => 'D']);
    $this->get($this->at($this->s, '/edit'))->assertOk()->assertDontSee('class="grip"', false);
    $events = $this->get($this->at($this->s, '/edit?letterOrder=events'))->assertOk();
    expect(substr_count($events->getContent(), 'class="grip"'))->toBe(3); // D overlaps nothing

    $this->postJson($this->at($this->s, '/order'), ['items' => ["quotes:{$c->id}", "events:{$a->id}", "letters:{$b->id}"]])->assertOk();
    $order = fn () => $this->s->fresh()->everything()->map(fn ($e) => $e::type().':'.$e->id)->all();
    expect($order())->toBe(["quotes:{$c->id}", "events:{$a->id}", "letters:{$b->id}", "events:{$d->id}"]);
    expect(collect($this->s->fresh()->toTimeline()['tracks']['quotes'])->first()['pos'])->toBe(1);
    $this->postJson($this->at($this->s, '/order'), ['items' => ['events:99999']])->assertNotFound();
});

it('puts an entry dated just "1600" after a letter of 1 August 1600, but keeps dated letters in their months', function () {
    $ev = $this->s->events()->create(['year' => 1600, 'title' => 'Moves to Prague']);
    $aug = $this->s->letters()->create(['year' => 1600, 'month' => 8, 'day' => 1, 'direction' => 'sent', 'correspondent' => 'Mästlin']);
    $mar = $this->s->letters()->create(['year' => 1600, 'month' => 3, 'direction' => 'sent', 'correspondent' => 'Herwart']);
    $order = fn () => $this->s->fresh()->everything()->map(fn ($e) => $e::type().':'.$e->id)->all();
    expect($order())->toBe(["events:{$ev->id}", "letters:{$mar->id}", "letters:{$aug->id}"]);

    $this->postJson($this->at($this->s, '/order'), ['items' => ["letters:{$mar->id}", "letters:{$aug->id}", "events:{$ev->id}"]])->assertOk();
    expect($order())->toBe(["letters:{$mar->id}", "letters:{$aug->id}", "events:{$ev->id}"])
        ->and($ev->fresh()->sort_at)->toEqualWithDelta($aug->span()[0], 1e-8)->and($aug->fresh()->sort_at)->toBeNull();
    // Present steps through it there too
    expect(collect($this->s->fresh()->toTimeline()['tracks']['events'])->first()['sa'])->toEqualWithDelta($aug->span()[0], 1e-8);

    // August can't go before March
    $this->postJson($this->at($this->s, '/order'), ['items' => ["letters:{$aug->id}", "letters:{$mar->id}"]])->assertStatus(422)->assertJsonFragment(['message' => 'Mar 1600 · To Herwart can’t go there: that’s outside its date.']);
    // and back to the start of the year
    $this->postJson($this->at($this->s, '/order'), ['items' => ["events:{$ev->id}", "letters:{$mar->id}", "letters:{$aug->id}"]])->assertOk();
    expect($ev->fresh()->sort_at)->toBeNull()->and($order()[0])->toBe("events:{$ev->id}");
});

it('starts a timeline with secondary lit off and pictures full screen, both switchable in Settings', function () {
    $d = $this->s->fresh()->toTimeline();
    expect($d['presentQuotes'])->toBeFalse()->and($d['presentPictures'])->toBeTrue();
    $this->put(($this->u)(), ['name' => $this->s->name, 'basemap' => $this->s->basemap ?? 'natural', 'present_quotes' => '1', 'present_pictures' => '0'])->assertSessionHasNoErrors();
    expect($this->s->fresh()->present_quotes)->toBeTrue()->and($this->s->fresh()->present_pictures)->toBeFalse();
    $this->get(($this->u)('/settings'))->assertSee('Each picture full screen as the presentation goes on');
});
