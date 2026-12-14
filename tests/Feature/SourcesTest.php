<?php

use App\Models\Location;
use App\Models\Quote;
use App\Models\Source;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->s = $this->subject();
    $this->u = fn (string $path = '') => $this->at($this->s, $path);
});

it('turns references typed before into works with a page each, merging the same work', function () {
    $m = require base_path('database/migrations/2026_12_13_000011_central_sources.php');
    $m->down(); // back to free-text references
    $now = now();
    DB::table('locations')->insert([
        ['subject_id' => $this->s->id, 'place' => 'Graz', 'lat' => 47, 'lon' => 15, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right', 'visit' => false, 'source' => 'Knobloch, *Nova Stereometria* p. 17-18', 'created_at' => $now, 'updated_at' => $now],
        ['subject_id' => $this->s->id, 'place' => 'Linz', 'lat' => 48, 'lon' => 14, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right', 'visit' => false, 'source' => null, 'created_at' => $now, 'updated_at' => $now],
    ]);
    DB::table('quotes')->insert(['subject_id' => $this->s->id, 'year' => 1615, 'text' => 'Wine.', 'source_short' => 'Knobloch, Nova Stereometria, 18.',
        'source_full' => 'Knobloch, Eberhard. *Nova Stereometria*. Paris, 2018.', 'created_at' => $now, 'updated_at' => $now]);
    DB::table('letters')->insert(['subject_id' => $this->s->id, 'year' => 1613, 'direction' => 'sent', 'correspondent' => 'Bernegger', 'reference' => 'KGW 17, no. 669', 'created_at' => $now, 'updated_at' => $now]);
    $m->up();

    expect(Source::orderBy('short')->get(['short', 'full'])->toArray())->toBe([
        ['short' => 'KGW 17', 'full' => null],
        ['short' => 'Knobloch, *Nova Stereometria*', 'full' => 'Knobloch, Eberhard. *Nova Stereometria*. Paris, 2018.'],
    ]);
    expect(Location::where('place', 'Graz')->first()->citation())->toBe('Knobloch, *Nova Stereometria*, p. 17-18')
        ->and(Location::where('place', 'Linz')->first()->citation())->toBeNull()
        ->and(Quote::first()->citation())->toBe('Knobloch, *Nova Stereometria*, 18')
        ->and(App\Models\Letter::first()->citation())->toBe('KGW 17, no. 669');
});

it('cites a work from the shared list, or adds a new one, with a page per entry', function () {
    // a new work from the quote form
    $this->post(($this->u)('/quotes'), ['year' => 1615, 'text' => 'Wine.', 'source_id' => 'new', 'source_short' => 'Knobloch, *Nova Stereometria*',
        'source_full' => 'Knobloch, Eberhard. *Nova Stereometria*. 2018.', 'source_locator' => 'p. 18'])->assertSessionHasNoErrors();
    $work = Source::sole();
    // the same work, picked from the list on a place, with another page
    $this->post(($this->u)('/locations'), ['place' => 'Linz', 'lat' => 48.3, 'lon' => 14.3, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right',
        'source_id' => $work->id, 'source_locator' => 'p. 21'])->assertSessionHasNoErrors();
    // typing the same work again as "new" finds it rather than adding a second
    $this->post(($this->u)('/events'), ['year' => 1611, 'title' => 'Barbara dies', 'source_id' => 'new', 'source_short' => 'knobloch, Nova Stereometria'])->assertSessionHasNoErrors();
    expect(Source::count())->toBe(1)
        ->and(Location::sole()->citation())->toBe('Knobloch, *Nova Stereometria*, p. 21')
        ->and(App\Models\LifeEvent::sole()->citation())->toBe('Knobloch, *Nova Stereometria*');
    // optional elsewhere: "new" left blank means none; quotes need one
    $this->post(($this->u)('/letters'), ['year' => 1613, 'direction' => 'sent', 'correspondent' => 'B', 'source_id' => 'new', 'source_short' => ''])->assertSessionHasNoErrors();
    expect(App\Models\Letter::sole()->source_id)->toBeNull();
    $this->post(($this->u)('/quotes'), ['year' => 1615, 'text' => 'x', 'source_id' => 'new', 'source_short' => ''])->assertSessionHasErrors('source_id');
    // another timeline's work can't be cited
    $other = $this->subject(['name' => 'Galileo'])->sources()->create(['short' => 'Drake']);
    $this->post(($this->u)('/quotes'), ['year' => 1615, 'text' => 'x', 'source_id' => $other->id])->assertSessionHasErrors('source_id');
});

it('edits, merges and deletes references in one place', function () {
    $a = $this->s->sources()->create(['short' => 'Caspar']);
    $b = $this->s->sources()->create(['short' => 'Caspar, *Kepler*', 'full' => 'Caspar, Max. *Kepler*. Dover, 1993.']);
    $loc = $this->s->locations()->create(['place' => 'Graz', 'lat' => 47, 'lon' => 15, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right', 'source_id' => $a->id, 'source_locator' => '50']);
    $this->get(($this->u)('/references'))->assertOk()->assertSee('Caspar, *Kepler*')->assertSee('Cited 1 time')->assertSee('References');
    $this->get(($this->u)('/edit'))->assertSee(($this->u)('/references'), false);

    // correcting the short form changes every citation
    $this->put(($this->u)("/references/{$a->id}"), ['short' => 'Caspar, Kepler', 'full' => ''])->assertRedirect();
    expect($loc->fresh()->citation())->toBe('Caspar, Kepler, 50');
    // merging moves the citations over and removes the duplicate
    $this->put(($this->u)("/references/{$a->id}"), ['short' => 'Caspar, Kepler', 'merge_into' => $b->id])->assertRedirect();
    expect(Source::count())->toBe(1)->and($loc->fresh()->citation())->toBe('Caspar, *Kepler*, 50');
    // a cited work can't be deleted; an unused one can
    $this->delete(($this->u)("/references/{$b->id}"))->assertStatus(422);
    $c = $this->s->sources()->create(['short' => 'Unused']);
    $this->delete(($this->u)("/references/{$c->id}"))->assertRedirect();
    expect(Source::count())->toBe(1);
    // a deleted timeline takes its references with it
    $this->s->delete();
    expect(Source::count())->toBe(0);
});

it('offers a direct source action on a book and saves a new reference with its page', function () {
    $this->s->sources()->create(['short' => 'Existing reference']);
    $this->get(($this->u)('/publications/new'))->assertOk()
        ->assertSee('id="book-source"', false)->assertSee('+ Add new source')
        ->assertSee('+ Add new picture source')->assertSee('==double equals==');
    $this->post(($this->u)('/publications'), [
        'year' => 1609, 'title' => 'Astronomia nova', 'source_id' => 'new',
        'source_short' => 'Catalogue', 'source_locator' => 'p. 12',
        'extracts' => [['text' => 'A ==marked== passage.', 'translation' => 'A ==translation==.']],
    ])->assertSessionHasNoErrors();

    $book = $this->s->publications()->sole();
    expect($book->citation())->toBe('Catalogue, p. 12')
        ->and($book->extracts()->sole()->text)->toBe('A ==marked== passage.');
});
