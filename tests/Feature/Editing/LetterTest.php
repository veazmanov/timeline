<?php

use App\Models\Letter;
use App\Models\Person;
use App\Models\Place;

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
    $person = Person::sole();
    expect($person->name)->toBe('Bernegger')->and($l->person_id)->toBe($person->id)->and($l->correspondent_place_id)->toBe(Place::where('name', 'Strasbourg')->value('id'));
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
    $linz = Place::where('name', 'Linz')->value('id');
    expect($l->sent_from_id)->toBe($linz);
    $this->get(($this->u)("/letters/{$l->id}/edit"))->assertSee('<option value="'.$linz.'" selected>Linz</option>', false);
    expect(collect($this->s->fresh()->toTimeline()['tracks']['letters'])->firstWhere('id', $l->id)['sentFrom'])->toBe('Linz');
    $this->get(($this->u)('/download.txt'))->assertSee('Sent from: Linz');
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
    expect(Letter::withSuggestions()->where('correspondent', 'Mästlin')->first())->circa->toBeTrue()->year->toBe(1620);
});
