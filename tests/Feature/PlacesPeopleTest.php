<?php

use App\Models\Letter;
use App\Models\Location;
use App\Models\Person;
use App\Models\Place;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->s = $this->subject();
    $this->u = fn (string $path = '') => $this->at($this->s, $path);
});

it('gathers the places and people typed before into central lists', function () {
    $m = require base_path('database/migrations/2026_12_13_000014_places_and_people.php');
    // The later display_place_id foreign key also depends on places.
    $placement = require base_path('database/migrations/2026_12_15_000001_add_display_placement_to_letters.php');
    $placement->down();
    $m->down();
    $now = now();
    foreach ([['Linz', 48.3], ['Linz', 48.3], ['Prague', 50.1]] as [$name, $lat]) {
        DB::table('locations')->insert(['subject_id' => $this->s->id, 'place' => $name, 'lat' => $lat, 'lon' => 14, 'start_year' => 1600, 'end_year' => 1601,
            'label' => 'right', 'visit' => false, 'created_at' => $now, 'updated_at' => $now]);
    }
    foreach (['Mästlin', 'mästlin '] as $who) {
        DB::table('letters')->insert(['subject_id' => $this->s->id, 'year' => 1600, 'direction' => 'sent', 'correspondent' => $who,
            'correspondent_place' => 'Tübingen', 'sent_from' => 'Linz', 'created_at' => $now, 'updated_at' => $now]);
    }
    $m->up();
    $placement->up();

    expect(Place::orderBy('name')->pluck('name')->all())->toBe(['Linz', 'Prague', 'Tübingen'])
        ->and(Location::whereNull('place_id')->count())->toBe(0)
        ->and(Person::count())->toBe(1)
        ->and(Person::sole()->place->name)->toBe('Tübingen')
        ->and(Letter::pluck('sent_from_id')->unique()->all())->toBe([Place::where('name', 'Linz')->value('id')]);
});

it('picks a stay\'s place from the list, or adds a new one, and moves every stay when the place is corrected', function () {
    $this->post(($this->u)('/locations'), ['place_id' => 'new', 'place' => 'Graz', 'modern' => 'Styria', 'lat' => 47.07, 'lon' => 15.44,
        'start_year' => 1594, 'end_year' => 1600, 'label' => 'right'])->assertSessionHasNoErrors();
    $graz = Place::sole();
    $this->post(($this->u)('/locations'), ['place_id' => $graz->id, 'start_year' => 1601, 'end_year' => 1601, 'label' => 'right', 'visit' => '1'])->assertSessionHasNoErrors();
    expect(Location::where('place_id', $graz->id)->count())->toBe(2);
    // a new place needs coordinates; nothing chosen at all is an error
    $this->post(($this->u)('/locations'), ['place_id' => 'new', 'place' => 'Nowhere', 'start_year' => 1602, 'end_year' => 1602, 'label' => 'right'])->assertSessionHasErrors('lat');
    $this->post(($this->u)('/locations'), ['place_id' => '', 'start_year' => 1602, 'end_year' => 1602, 'label' => 'right'])->assertSessionHasErrors('place');

    $this->get(($this->u)('/places'))->assertOk()->assertSee('Graz')->assertSee('Used 2 times');
    $this->put(($this->u)("/places/{$graz->id}"), ['name' => 'Grätz', 'modern' => 'Styria, Austria', 'lat' => 47.0707, 'lon' => 15.4395])->assertRedirect();
    expect(Location::pluck('place')->unique()->all())->toBe(['Grätz'])->and(Location::first()->lat)->toBe(47.0707);
    expect(collect($this->s->fresh()->toTimeline()['tracks']['locations'])->pluck('place')->unique()->all())->toBe(['Grätz']);
});

it('merges two spellings of a place, and keeps a place in use from being deleted', function () {
    $a = $this->s->locations()->create(['place' => 'Prag', 'lat' => 50.08, 'lon' => 14.42, 'start_year' => 1600, 'end_year' => 1601, 'label' => 'right']);
    $b = $this->s->locations()->create(['place' => 'Prague', 'lat' => 50.09, 'lon' => 14.42, 'start_year' => 1602, 'end_year' => 1612, 'label' => 'right']);
    $prag = Place::where('name', 'Prag')->sole(); $prague = Place::where('name', 'Prague')->sole();
    $this->delete(($this->u)("/places/{$prague->id}"))->assertStatus(422);
    $this->put(($this->u)("/places/{$prag->id}"), ['name' => 'Prag', 'lat' => 50.08, 'lon' => 14.42, 'merge_into' => $prague->id])->assertRedirect();
    expect(Place::count())->toBe(1)->and($a->fresh()->place)->toBe('Prague')->and($a->fresh()->place_id)->toBe($prague->id);
});

it('keeps correspondents as people with a usual place, used when a letter gives none', function () {
    $this->s->places()->create(['name' => 'Strasbourg', 'lat' => 48.58, 'lon' => 7.75]);
    $str = Place::sole();
    $this->post(($this->u)('/people'), ['name' => 'Matthias Bernegger', 'place_id' => $str->id])->assertRedirect();
    $mb = Person::sole();
    $this->post(($this->u)('/letters'), ['year' => 1613, 'direction' => 'sent', 'person_id' => $mb->id, 'correspondent_place_id' => '', 'sent_from_id' => ''])->assertSessionHasNoErrors();
    $l = Letter::sole();
    expect($l->correspondent)->toBe('Matthias Bernegger')->and($l->correspondent_place_id)->toBeNull();
    expect($this->s->fresh()->toTimeline()['tracks']['letters'][0]['place'])->toBe('Strasbourg');

    // renaming the person renames them on every letter; a new person from the form joins the list
    $this->put(($this->u)("/people/{$mb->id}"), ['name' => 'M. Bernegger', 'place_id' => $str->id])->assertRedirect();
    expect($l->fresh()->correspondent)->toBe('M. Bernegger');
    $this->post(($this->u)('/letters'), ['year' => 1614, 'direction' => 'received', 'person_id' => 'new', 'correspondent' => 'Galileo',
        'correspondent_place_id' => 'new', 'correspondent_place' => 'Padua'])->assertSessionHasNoErrors();
    expect(Person::count())->toBe(2)->and(Place::where('name', 'Padua')->exists())->toBeTrue();
    $this->post(($this->u)('/letters'), ['year' => 1614, 'direction' => 'sent', 'person_id' => 'new', 'correspondent' => ''])->assertSessionHasErrors('correspondent');

    // merging two spellings moves the letters
    $g2 = $this->s->people()->create(['name' => 'Galilei']);
    $this->s->letters()->create(['year' => 1610, 'direction' => 'received', 'person_id' => $g2->id, 'correspondent' => 'Galilei']);
    $galileo = Person::where('name', 'Galileo')->sole();
    $this->put(($this->u)("/people/{$g2->id}"), ['name' => 'Galilei', 'merge_into' => $galileo->id])->assertRedirect();
    expect(Letter::where('person_id', $galileo->id)->count())->toBe(2)->and(Letter::where('correspondent', 'Galileo')->count())->toBe(2);
    $this->get(($this->u)('/people'))->assertOk()->assertSee('2 letters');
});
