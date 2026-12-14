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

    $bernegger = App\Models\Person::where('name', 'Matthias Bernegger')->sole();
    $this->get(($this->u)('/letters/new'))->assertSee('<option value="'.$bernegger->id.'" >Matthias Bernegger</option>', false);
    // one shared list of references: the quote's work and the place's work both appear in every form
    foreach (['/quotes/new', '/locations/new', '/letters/new', '/events/new', '/publications/new'] as $form) {
        $this->get(($this->u)($form))->assertSeeInOrder(['name="source_id"', 'Knobloch</option>', 'Knobloch, Nova Stereometria</option>', 'New reference'], false);
    }
    $linz = App\Models\Place::where('name', 'Linz')->sole();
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
    $this->get(($this->u)())->assertOk()->assertSeeInOrder(['>Present</a>', '>Edit</a>'], false)
        ->assertDontSee('after Knobloch')->assertDontSee('>Entries</a>', false);
    $this->get(($this->u)('/map'))->assertOk()->assertDontSee('after Knobloch')->assertSee('>Entries</a>', false);
    $this->get(($this->u)('/edit'))->assertOk()->assertDontSee('after Knobloch');
});

function photo(string $name): Illuminate\Http\UploadedFile
{
    return new Illuminate\Http\UploadedFile(base_path("tests/fixtures/{$name}"), $name, null, null, true);
}

it('refuses uploads: pictures are added by link only', function () {
    $this->get(($this->u)('/publications/new'))->assertDontSee('type="file"', false)->assertSee('name="image_links"', false);
    $this->post(($this->u)('/publications'), ['year' => 1609, 'title' => 'Astronomia nova', 'images' => [photo('title-page.jpg')]])
        ->assertSessionHasErrors('images');
    expect(Publication::count())->toBe(0);
});

/** A picture uploaded before uploads were switched off. */
function uploaded(App\Models\Entry $entry, string $caption): App\Models\Image
{
    $path = "images/{$entry->subject_id}/".uniqid().'.jpg';
    Illuminate\Support\Facades\Storage::disk('local')->put($path, file_get_contents(base_path('tests/fixtures/title-page.jpg')));

    return $entry->images()->create(['subject_id' => $entry->subject_id, 'path' => $path, 'caption' => $caption, 'position' => 1]);
}

it('still serves earlier uploads through the private link, and deletes their files with the entry', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    $p = $this->s->publications()->create(['year' => 1609, 'title' => 'Astronomia nova', 'title_translated' => 'New Astronomy']);
    $img = uploaded($p, 'Title page');

    $this->get($img->url())->assertOk();
    $other = $this->subject(['name' => 'Tycho Brahe']);
    $this->get("/t/{$other->code}/images/{$img->id}")->assertNotFound();
    expect($this->s->fresh()->toTimeline()['tracks']['publications'][0]['images'][0]['caption'])->toBe('Title page');

    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1609, 'month' => '', 'title' => 'Astronomia nova',
        'captions' => [$img->id => 'Title page, Prague 1609']])->assertSessionHasNoErrors();
    expect($img->fresh()->caption)->toBe('Title page, Prague 1609');

    $this->delete(($this->u)("/publications/{$p->id}"));
    Illuminate\Support\Facades\Storage::disk('local')->assertMissing($img->path);
    expect(App\Models\Image::count())->toBe(0);
});

it('removes a timeline\'s uploaded files when the timeline is deleted', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    $l = $this->s->letters()->create(['year' => 1613, 'direction' => 'sent', 'correspondent' => 'X']);
    $path = uploaded($l, 'Letter')->path;
    $this->delete(($this->u)(), ['confirm' => 'delete']);
    Illuminate\Support\Facades\Storage::disk('local')->assertMissing($path);
});

it('makes every picture openable full screen', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium']);
    $p->images()->create(['subject_id' => $this->s->id, 'link' => 'https://drive.vjbe.net/m.webp', 'caption' => 'Title page', 'position' => 1]);
    $this->get(($this->u)('/edit'))->assertSee('data-gallery', false)->assertSee('data-zoom', false)->assertSee('js/lightbox.js', false);
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('data-zoom', false);
    $this->get(($this->u)())->assertSee('js/lightbox.js', false);
});

it('records major life events, with private notes', function () {
    $this->s->locations()->create(['place' => 'Prague', 'lat' => 50.09, 'lon' => 14.42, 'start_year' => 1600, 'end_year' => 1612, 'label' => 'right']);
    $this->get(($this->u)('/events/new?year=1611'))->assertOk()->assertSee('What happened');
    $this->post(($this->u)('/events'), ['year' => 1611, 'month' => 7, 'day' => 3, 'title' => 'Barbara dies', 'note' => 'Of typhus, brought by the soldiers.'])
        ->assertSessionHasNoErrors();

    $e = App\Models\LifeEvent::firstOrFail();
    expect($e->dateLabel())->toBe('3 Jul 1611')->and($e->subject_id)->toBe($this->s->id);
    $this->get(($this->u)('/edit'))->assertSee('+ Event')->assertSee('Barbara dies')->assertSee('Of typhus');

    $data = $this->s->fresh()->toTimeline();
    expect($data['tracks']['events'][0])->toMatchArray(['title' => 'Barbara dies', 'when' => '3 Jul 1611', 'note' => 'Of typhus, brought by the soldiers.']);
    $this->post(($this->u)('/events'), ['year' => 1611])->assertSessionHasErrors('title');
});

it('adds images by link, with a caption after a space, and leaves the linked file alone when removed', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    $this->post(($this->u)('/publications'), ['year' => 1596, 'title' => 'Mysterium cosmographicum',
        'image_links' => "https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp Title page of the Mysterium\nhttps://drive.vjbe.net/solids.webp The nested solids", 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])
        ->assertSessionHasNoErrors();
    $p = Publication::firstOrFail();
    expect($p->images->map->only(['link', 'caption'])->all())->toBe([
        ['link' => 'https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp', 'caption' => 'Title page of the Mysterium'],
        ['link' => 'https://drive.vjbe.net/solids.webp', 'caption' => 'The nested solids'],
    ]);
    expect($this->s->fresh()->toTimeline()['tracks']['publications'][0]['images'][0]['url'])
        ->toBe('https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp');
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('https://drive.vjbe.net/solids.webp');

    $this->deleteJson(($this->u)("/publications/{$p->id}/images/{$p->images->last()->id}"))->assertOk();
    expect($p->fresh()->images)->toHaveCount(1);

    $this->post(($this->u)('/publications'), ['year' => 1596, 'title' => 'X', 'image_links' => 'drive.vjbe.net/no-scheme.webp', 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])
        ->assertSessionHasErrors('image_links');
});

it('renders every entry form', function (string $type) {
    $this->get(($this->u)("/{$type}/new"))->assertOk();
})->with(['locations', 'events', 'letters', 'publications', 'quotes']);

it('lets each window, Edit or Present, decide on secondary lit, starting from the setting', function () {
    $this->s->locations()->create(['place' => 'Prague', 'lat' => 50.09, 'lon' => 14.42, 'start_year' => 1600, 'end_year' => 1612, 'label' => 'right']);
    $this->get(($this->u)())->assertSee('id="quotes-on"', false)->assertSee('"presentQuotes":false', false)->assertSee('id="fold"', false); // off by default
    $this->get(($this->u)('/map'))->assertSee('id="quotes-on"', false)->assertSee('"presentQuotes":false', false); // Edit has the same switch, off too
    $this->get('/v/'.$this->s->view_code)->assertSee('id="quotes-on"', false)->assertSee('"presentQuotes":false', false);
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

it('reorders pictures for the slideshow', function () {
    $this->post(($this->u)('/publications'), ['year' => 1596, 'title' => 'Mysterium',
        'image_links' => "https://drive.vjbe.net/a.webp A\nhttps://drive.vjbe.net/b.webp B\nhttps://drive.vjbe.net/c.webp C", 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])->assertSessionHasNoErrors();
    $p = Publication::firstOrFail();
    [$a, $b, $c] = $p->images->pluck('id')->all();
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('name="order[]"', false)->assertSee('data-move="-1"', false);

    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1596, 'title' => 'Mysterium', 'order' => [$c, $a, $b],
        'image_links' => 'https://drive.vjbe.net/d.webp D', 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])->assertSessionHasNoErrors();
    expect($p->fresh()->images->pluck('caption')->all())->toBe(['C', 'A', 'B', 'D'])
        ->and(collect($this->s->fresh()->toTimeline()['tracks']['publications'][0]['images'])->pluck('caption')->all())->toBe(['C', 'A', 'B', 'D']);
});

it('keeps extracts from a publication, in order, and shows them in Present mode', function () {
    $this->post(($this->u)('/publications'), ['year' => 1596, 'title' => 'Mysterium cosmographicum', 'extracts' => [
        ['text' => 'Terra est circulus mensor omnium', 'translation' => 'The earth is the circle that measures all', 'locator' => 'ch. 2'],
        ['text' => '  '], // the empty one the form always has
    ]])->assertSessionHasNoErrors();
    $p = Publication::firstOrFail();
    expect($p->extracts)->toHaveCount(1);
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('Terra est circulus mensor omnium')->assertSee('ch. 2');
    $this->get(($this->u)('/edit'))->assertSee('Terra est circulus mensor omnium');
    $first = $p->extracts->first();

    // add one, put it first, then remove the original
    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1596, 'title' => 'Mysterium cosmographicum', 'extracts' => [
        ['text' => 'Ad maiorem Dei gloriam'],
        ['id' => $first->id, 'text' => 'Terra est circulus mensor omnium', 'locator' => 'ch. 2'],
    ]])->assertSessionHasNoErrors();
    expect($p->fresh()->extracts->pluck('text')->all())->toBe(['Ad maiorem Dei gloriam', 'Terra est circulus mensor omnium'])
        ->and($p->fresh()->extracts->last()->id)->toBe($first->id);
    $this->get(($this->u)())->assertSee('"extracts":[{"text":"Ad maiorem Dei gloriam"', false);

    $this->deleteJson(($this->u)("/publications/{$p->id}/extracts/{$first->id}"))->assertOk();
    expect($p->fresh()->extracts->pluck('text')->all())->toBe(['Ad maiorem Dei gloriam']);

    // saving without the extracts part of the form leaves them alone; deleting the publication takes them with it
    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1597, 'title' => 'Mysterium cosmographicum'])->assertSessionHasNoErrors();
    expect($p->fresh()->extracts)->toHaveCount(1);
    $p->delete();
    expect(App\Models\Extract::count())->toBe(0);
});

it('lets one picture of a publication be its title page, which always comes first', function () {
    $this->post(($this->u)('/publications'), ['year' => 1596, 'title' => 'Mysterium',
        'image_links' => "https://drive.vjbe.net/solids.webp The nested solids\nhttps://drive.vjbe.net/tp.webp Title page", 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])->assertSessionHasNoErrors();
    $p = Publication::firstOrFail();
    // captioned "Title page", so it becomes the title page by itself, and goes first
    expect($p->images->pluck('caption')->all())->toBe(['Title page', 'The nested solids'])
        ->and($p->images->first()->title_page)->toBeTrue();
    $tl = $this->s->fresh()->toTimeline()['tracks']['publications'][0]['images'];
    expect($tl[0]['titlePage'])->toBeTrue()->and($tl[1]['titlePage'])->toBeFalse();
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('name="title_page"', false)->assertSee('No title page');

    // pick the other one; then none
    $solids = $p->images->last();
    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1596, 'title' => 'Mysterium', 'title_page' => $solids->id])->assertSessionHasNoErrors();
    expect($p->fresh()->images->where('title_page', true)->pluck('id')->all())->toBe([$solids->id]);
    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1596, 'title' => 'Mysterium', 'title_page' => ''])->assertSessionHasNoErrors();
    expect($p->fresh()->images->where('title_page', true))->toHaveCount(0);

    // letters have no title pages
    $this->get(($this->u)('/letters/new'))->assertDontSee('name="title_page"', false);
});

it('keeps the full text of a letter and its translation, shown in Present mode and in the download, beside the private summary', function () {
    $this->get(($this->u)('/letters/new'))->assertSee('name="body"', false)->assertSee('name="body_translation"', false);
    $this->post(($this->u)('/letters'), ['year' => 1613, 'direction' => 'sent', 'correspondent' => 'Bernegger', 'present' => '1',
        'summary' => 'Invites him to the wedding.', 'body' => "Clarissime Domine,\n\nnuptias celebrabo.", 'body_translation' => "Most distinguished sir,\n\nI shall celebrate my wedding."])
        ->assertSessionHasNoErrors();
    $l = Letter::firstOrFail();
    expect($l->body)->toBe("Clarissime Domine,\n\nnuptias celebrabo.");
    $data = $this->s->fresh()->toTimeline()['tracks']['letters'][0];
    expect($data['body'])->toContain('nuptias')->and($data['bodyTranslation'])->toContain('wedding');
    $this->get(($this->u)('/edit'))->assertSee('nuptias celebrabo');
    $this->get(($this->u)('/download.txt'))->assertSee('nuptias celebrabo')->assertSee('I shall celebrate my wedding.');
});

it('records where the correspondent was, and suggests it next time', function () {
    $this->s->locations()->create(['place' => 'Strasbourg', 'lat' => 48.58, 'lon' => 7.75, 'start_year' => 1600, 'end_year' => 1600, 'label' => 'right', 'visit' => true]);
    $this->post(($this->u)('/letters'), ['year' => 1613, 'direction' => 'sent', 'correspondent' => 'Bernegger',
        'correspondent_place' => 'Strasbourg', 'correspondent_lat' => 48.58, 'correspondent_lon' => 7.75])->assertSessionHasNoErrors();
    $l = Letter::sole();
    expect($l->correspondent_place)->toBe('Strasbourg')->and($l->correspondent_lat)->toBe(48.58);
    $d = $this->s->fresh()->toTimeline()['tracks']['letters'][0];
    expect($d['place'])->toBe('Strasbourg')->and($d['correspondent'])->toBe('Bernegger')->and($d['direction'])->toBe('sent');
    // Bernegger is now one of the People, usually at Strasbourg, which is one of the Places
    $person = App\Models\Person::sole();
    expect($person->name)->toBe('Bernegger')->and($l->person_id)->toBe($person->id)->and($l->correspondent_place_id)->toBe(App\Models\Place::where('name', 'Strasbourg')->value('id'));
    $this->get(($this->u)('/letters/new'))->assertSee('>Bernegger</option>', false)->assertSee('>Strasbourg</option>', false);
    $this->get(($this->u)('/edit'))->assertSee('To Bernegger')->assertSee('· Strasbourg', false);
    $this->get(($this->u)('/download.txt'))->assertSee('Letter: To Bernegger (Strasbourg)');
    // half a pair of coordinates is refused
    $this->post(($this->u)('/letters'), ['year' => 1613, 'direction' => 'sent', 'correspondent' => 'X', 'correspondent_lat' => 48])->assertSessionHasErrors('correspondent_lon');
});

it('puts a letter about a publication inside that book', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium cosmographicum', 'present' => true]);
    $this->get(($this->u)('/letters/new'))->assertSee('About a publication')->assertSee('Mysterium cosmographicum (1596)');
    $this->post(($this->u)('/letters'), ['year' => 1595, 'direction' => 'sent', 'correspondent' => 'Mästlin', 'publication_id' => $p->id, 'body' => 'De libro meo.'])->assertSessionHasNoErrors();
    $l = Letter::sole();
    expect($l->publication_id)->toBe($p->id);
    $tl = $this->s->fresh()->toTimeline()['tracks'];
    expect($tl['publications'][0]['letters'])->toBe([$l->id])->and($tl['letters'][0]['publicationId'])->toBe($p->id);
    $this->get(($this->u)('/edit'))->assertSee('opens inside that book');
    $this->get(($this->u)('/download.txt'))->assertSee('About: Mysterium cosmographicum');
    // another timeline's publication can't be picked; deleting the book keeps the letter
    $other = $this->subject(['name' => 'Galileo'])->publications()->create(['year' => 1610, 'title' => 'Sidereus nuncius']);
    $this->post(($this->u)('/letters'), ['year' => 1610, 'direction' => 'sent', 'correspondent' => 'G', 'publication_id' => $other->id])->assertSessionHasErrors('publication_id');
    $p->delete();
    expect($l->fresh()->publication_id)->toBeNull();
});

it('records where a letter was sent from, picked from the places the timeline knows', function () {
    $this->s->locations()->create(['place' => 'Linz', 'lat' => 48.3, 'lon' => 14.3, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right']);
    $this->s->letters()->create(['year' => 1610, 'direction' => 'received', 'correspondent' => 'Galileo', 'correspondent_place' => 'Padua']);
    $this->get(($this->u)('/letters/new'))->assertSee('name="sent_from_id"', false)->assertSeeInOrder(['>Linz</option>', '>Padua</option>'], false);

    $this->post(($this->u)('/letters'), ['year' => 1613, 'direction' => 'sent', 'correspondent' => 'Bernegger', 'sent_from' => 'Linz'])->assertSessionHasNoErrors();
    $l = Letter::where('correspondent', 'Bernegger')->sole();
    expect($l->sent_from)->toBe('Linz');
    $linz = App\Models\Place::where('name', 'Linz')->value('id');
    expect($l->sent_from_id)->toBe($linz);
    $this->get(($this->u)("/letters/{$l->id}/edit"))->assertSee('<option value="'.$linz.'" selected>Linz</option>', false);
    expect(collect($this->s->fresh()->toTimeline()['tracks']['letters'])->firstWhere('id', $l->id)['sentFrom'])->toBe('Linz');
    $this->get(($this->u)('/download.txt'))->assertSee('Sent from: Linz');
});

it('calls quotes secondary literature', function () {
    $this->get(($this->u)('/edit'))->assertSee('+ Secondary lit')->assertSee('secondary lit</label>', false);
    $this->get(($this->u)('/quotes/new'))->assertSee('Passage');
    $this->s->quotes()->create(['year' => 1600, 'text' => 'x'] + $this->cites($this->s, 'Caspar, 50.'));
    $this->get(($this->u)('/download.txt'))->assertSee('Secondary lit: Caspar, 50');
});

it('keeps the new-letter form short, and prefills from the People page and the map', function () {
    $p = $this->s->people()->create(['name' => 'Matthias Bernegger']);
    $html = $this->get($this->at($this->s, '/letters/new?person='.$p->id))->assertOk()->getContent();
    expect($html)->toContain('<option value="'.$p->id.'" selected')
        ->and($html)->toMatch('/<details class="form-part" +>\s*<summary>More:/');
    $this->get($this->at($this->s, '/people'))->assertSee($this->at($this->s, '/letters/new?person='.$p->id), false);
    $this->s->locations()->create(['place' => 'Linz', 'lat' => 48.3, 'lon' => 14.3, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right']);
    $this->get($this->at($this->s, '/map'))->assertSee('id="add-letter"', false);
    $this->get($this->at($this->s))->assertDontSee('id="add-letter"', false);
});

it('marks a letter date as circa', function () {
    $this->post($this->at($this->s, '/letters'), ['year' => 1613, 'direction' => 'sent', 'person_id' => 'new', 'correspondent' => 'Bernegger', 'circa' => '1'])
        ->assertSessionHasNoErrors();
    $l = $this->s->letters()->first();
    expect($l->circa)->toBeTrue()->and($l->dateLabel())->toBe('c. 1613')
        ->and($l->toTimeline()['when'])->toBe('c. 1613');
    $this->get($this->at($this->s, '/letters/'.$l->id.'/edit'))->assertSee('name="circa" value="1" checked', false);
    $this->put($this->at($this->s, '/letters/'.$l->id), ['year' => 1613, 'direction' => 'sent', 'person_id' => $l->person_id])->assertSessionHasNoErrors();
    expect($l->fresh()->circa)->toBeFalse();

    $this->post($this->at($this->s, '/suggestions'), ['json' => json_encode([['type' => 'letter', 'date' => 'c. 1620', 'correspondent' => 'Mästlin']])]);
    expect(App\Models\Letter::withSuggestions()->where('correspondent', 'Mästlin')->first())->circa->toBeTrue()->year->toBe(1620);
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
    expect(substr_count($this->get($this->at($this->s, '/edit'))->getContent(), 'class="grip"'))->toBe(3); // D overlaps nothing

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

it('gives a book its contents, with extracts and pictures under its parts', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium cosmographicum']);
    $this->put(($this->u)('/publications/'.$p->id), ['year' => 1596, 'title' => 'Mysterium cosmographicum',
        'parts' => [
            ['key' => 'new:a', 'heading' => 'Praefatio', 'locator' => 'pp. 3–6'],
            ['key' => 'new:b', 'heading' => 'Cap. II: the five solids', 'caption' => 'The nested solids'],
            ['key' => 'new:c', 'heading' => ''], // blank: dropped
        ],
        'extracts' => [['text' => 'Quid mundus', 'part' => 'new:a'], ['text' => 'Whole-book passage', 'part' => '']],
        'image_links' => "https://drive.vjbe.net/solids.webp The solids", 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons', 'image_links_part' => 'new:b',
    ])->assertSessionHasNoErrors();

    $p->refresh();
    [$pref, $cap2] = $p->parts->all();
    expect($p->parts->pluck('heading')->all())->toBe(['Praefatio', 'Cap. II: the five solids'])
        ->and($p->extracts->pluck('part_id')->all())->toBe([$pref->id, null])
        ->and($p->images->first()->part_id)->toBe($cap2->id);

    $d = collect($this->s->fresh()->toTimeline()['tracks']['publications'])->first();
    expect($d['parts'][1])->toMatchArray(['heading' => 'Cap. II: the five solids', 'caption' => 'The nested solids'])
        ->and($d['images'][0]['part'])->toBe($cap2->id)->and($d['extracts'][0]['part'])->toBe($pref->id);

    // the form shows them back; reordering and removing a part leaves its extracts with the book
    $this->get(($this->u)('/publications/'.$p->id.'/edit'))->assertSee('value="id:'.$pref->id.'"', false)->assertSee('Praefatio');
    $this->put(($this->u)('/publications/'.$p->id), ['year' => 1596, 'title' => 'Mysterium cosmographicum',
        'parts' => [['key' => 'id:'.$cap2->id, 'heading' => 'Cap. II'], ['key' => 'id:'.$pref->id, 'heading' => 'Praefatio']],
        'extracts' => [['id' => $p->extracts[0]->id, 'text' => 'Quid mundus', 'part' => 'id:'.$pref->id]],
    ])->assertSessionHasNoErrors();
    $this->deleteJson(($this->u)('/publications/'.$p->id.'/parts/'.$pref->id))->assertOk();
    $p->refresh();
    expect($p->parts->pluck('heading')->all())->toBe(['Cap. II'])->and($p->extracts->first()->part_id)->toBeNull()
        ->and($p->images->first()->part_id)->toBe($cap2->id); // no parts list for pictures on this form: left as they were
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
    App\Models\BookPart::forceCreate(['id' => $l->parts->first()->id, 'publication_id' => $p->id, 'heading' => 'x'])->delete();
    expect($l->images()->whereNotNull('part_id')->count())->toBe(2);
});

it('takes a picture as a bare link; a caption and a source are optional, and the source is shown with it', function () {
    $e = $this->s->events()->create(['year' => 1613, 'title' => 'Marries Susanna']);
    $url = ($this->u)('/events/'.$e->id);
    // a bare link, dots and all, as the form sends it: no caption, no source
    $comet = 'https://drive.vjbe.net/2026-12-14-von-einem-schrecklichen-vnd-wunderbarlichen-cometen-so-sich-den-dienstag-nach-martini-dieses-lauffenden-m.-d.-lxxvij.-jahrs-am-himmel-erzeiget-hat-grayscale.webp';
    $blank = ['image_links_source' => '', 'image_links_source_short' => '', 'image_links_source_full' => '', 'image_links_locator' => ''];
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_links' => $comet] + $blank)->assertSessionHasNoErrors();
    expect($e->fresh()->images->sole()->only(['link', 'caption', 'source_id']))->toBe(['link' => $comet, 'caption' => null, 'source_id' => null]);
    $this->get($url.'/edit')->assertOk()->assertSee($comet)->assertDontSee('Needs a');
    $this->get(($this->u)())->assertOk();
    // "New reference" left blank is no reference; just a full citation names it
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_links' => $comet, 'image_links_source' => 'new'] + $blank)->assertSessionHasNoErrors();
    expect($this->s->sources()->count())->toBe(0);
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_links' => $comet, 'image_links_source' => 'new', 'image_links_source_full' => 'Merian, 1649.'] + $blank)->assertSessionHasNoErrors();
    expect($this->s->sources()->sole()->short)->toBe('Merian, 1649.');
    $e->images()->delete();

    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_links' => 'https://drive.vjbe.net/eferding.webp Eferding church',
        'image_links_source' => 'new', 'image_links_source_short' => 'Merian, *Topographia Austriae*', 'image_links_locator' => 'plate 12'])->assertSessionHasNoErrors();
    $img = $e->fresh()->images->sole();
    expect($img->caption)->toBe('Eferding church')->and($img->citation())->toBe('Merian, *Topographia Austriae*, plate 12');
    expect(collect($this->s->fresh()->toTimeline()['tracks']['events'])->first()['images'][0]['source'])->toBe('Merian, *Topographia Austriae*, plate 12');

    // a saved picture's source can be changed (to another of this timeline's references only), or taken off
    $other = App\Models\Source::findOrAdd($this->s, 'Wikimedia Commons');
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_sources' => [$img->id => $other->id], 'image_locators' => [$img->id => '']]);
    expect($img->fresh()->citation())->toBe('Wikimedia Commons');
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_sources' => [$img->id => '']])->assertSessionHasNoErrors();
    expect($img->fresh()->source_id)->toBeNull();
    expect($other->fresh()->uses())->toBe(0); // (images count as uses too)
    $img->update(['source_id' => $other->id]);
    expect($other->fresh()->uses())->toBe(1);
});

it('starts a timeline with secondary lit off and pictures full screen, both switchable in Settings', function () {
    $d = $this->s->fresh()->toTimeline();
    expect($d['presentQuotes'])->toBeFalse()->and($d['presentPictures'])->toBeTrue();
    $this->put(($this->u)(), ['name' => $this->s->name, 'basemap' => $this->s->basemap ?? 'natural', 'present_quotes' => '1', 'present_pictures' => '0'])->assertSessionHasNoErrors();
    expect($this->s->fresh()->present_quotes)->toBeTrue()->and($this->s->fresh()->present_pictures)->toBeFalse();
    $this->get(($this->u)('/settings'))->assertSee('Each picture full screen as the presentation goes on');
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
    $this->get(($this->u)('/edit'))->assertSee('Wedding of Johannes Kepler and Susanna Reuttinger')->assertSee('Eferding');
    $this->get(($this->u)('/download.txt'))->assertSee('Wedding of Johannes Kepler and Susanna Reuttinger')->assertSee('Place: Eferding');

    // turned into an ordinary event it loses the names; History brings them back, and restores a deleted one whole
    $this->put(($this->u)('/events/'.$w->id), ['year' => 1613, 'kind' => '', 'title' => 'Marries Susanna'])->assertSessionHasNoErrors();
    expect($w->fresh()->only(['kind', 'name_1', 'place', 'title']))->toBe(['kind' => null, 'name_1' => null, 'place' => null, 'title' => 'Marries Susanna']);
    $undo = fn (string $action) => $this->post(($this->u)('/history/'.App\Models\Change::where('action', $action)->latest('id')->first()->id.'/undo'))->assertRedirect();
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
    expect(App\Models\LifeEvent::withSuggestions()->where('suggested', true)->sole())->title->toBe('Wedding of Johannes Kepler and Barbara Müller')->dateLabel()->toBe('c. 27 Apr 1597');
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
    $c = App\Models\Change::where('action', 'updated')->latest('id')->first();
    expect($c->fields)->toBe(['elsewhere']);
    $this->post(($this->u)('/history/'.$c->id.'/undo'));
    expect($hven->fresh()->elsewhere)->toBeTrue();

    $this->post(($this->u)('/events'), ['year' => 1577, 'title' => 'A comet over Europe', 'elsewhere' => '1', 'present' => '1'])->assertSessionHasNoErrors();
    expect($this->s->fresh()->toTimeline()['tracks']['events'][0]['elsewhere'])->toBeTrue();
    $this->get(($this->u)('/download.txt'))->assertSee('A comet over Europe (elsewhere)');
    $this->post(($this->u)('/suggestions'), ['json' => json_encode([['type' => 'location', 'from' => '1600', 'place' => 'Benátky', 'lat' => 50.3, 'lon' => 14.8, 'elsewhere' => true]])]);
    expect(App\Models\Location::withSuggestions()->where('suggested', true)->sole()->elsewhere)->toBeTrue();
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
    expect(App\Models\Location::whereKey($ids)->orderBy('id')->pluck('zoom_out')->all())->toBe([1, 0, 0]);
});
