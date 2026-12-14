<?php

use App\Models\LifeEvent;
use App\Models\Letter;
use App\Models\Quote;

beforeEach(function () {
    $this->s = $this->subject();
    $this->u = fn (string $path = '') => $this->at($this->s, $path);
});

it('takes suggestions as JSON, keeps them out of the map until confirmed, and confirms or rejects them', function () {
    $json = json_encode([
        ['type' => 'event', 'date' => '1613-10-30', 'title' => 'Marries Susanna Reuttinger', 'caption' => 'In Eferding.',
            'source' => 'Baumgardt, *Johannes Kepler*, The Difficult Years in Linz', 'source_full' => 'Baumgardt, Carola. *Johannes Kepler: Life and Letters*. 1951.'],
        ['type' => 'letter', 'date' => '1630', 'direction' => 'received', 'correspondent' => 'Matthias Bernegger', 'correspondent_place' => 'Strasbourg', 'body' => 'I myself…'],
        ['type' => 'secondary lit', 'date' => '1615', 'text' => 'Wine barrels.', 'source' => 'Baumgardt, *Johannes Kepler*, The Difficult Years in Linz'],
        ['type' => 'event', 'title' => 'no date'],
        ['type' => 'comet', 'date' => '1607'],
    ]);
    $this->post(($this->u)('/suggestions'), ['json' => $json])->assertRedirect()
        ->assertSessionHas('status', fn ($s) => str_contains($s, 'Added 3 suggestions') && str_contains($s, 'Skipped 2'));

    // hidden everywhere until confirmed
    expect(LifeEvent::count())->toBe(0)->and(LifeEvent::withSuggestions()->count())->toBe(1);
    expect($this->s->fresh()->toTimeline()['tracks']['events'])->toBe([]);
    $this->get(($this->u)('/download.txt'))->assertDontSee('Susanna');
    $page = $this->get(($this->u)('/edit'))->assertSee('Suggestions')->assertSee('Marries Susanna Reuttinger')->assertSee('Confirm all 3');
    expect(App\Models\Person::where('name', 'Matthias Bernegger')->exists())->toBeTrue();

    $event = LifeEvent::withSuggestions()->sole();
    expect($event->citation())->toBe('Baumgardt, *Johannes Kepler*, The Difficult Years in Linz');
    $this->get(($this->u)("/events/{$event->id}/edit"))->assertOk(); // can be edited before confirming
    $this->post(($this->u)("/events/{$event->id}/confirm"))->assertRedirect();
    expect(LifeEvent::count())->toBe(1)->and($this->s->fresh()->toTimeline()['tracks']['events'][0]['title'])->toBe('Marries Susanna Reuttinger');

    $letter = Letter::withSuggestions()->sole();
    $this->delete(($this->u)("/letters/{$letter->id}"))->assertRedirect()->assertSessionHas('status', fn ($s) => str_starts_with($s, 'Rejected'));
    expect(Letter::withSuggestions()->count())->toBe(0);

    $this->post(($this->u)('/suggestions/all'), ['do' => 'confirm'])->assertRedirect();
    expect(Quote::count())->toBe(1);
    $this->post(($this->u)('/suggestions'), ['json' => 'not json'])->assertSessionHasErrors('json');
});

it('takes a book with its contents from a suggestions file', function () {
    $s = $this->subject();
    $this->post($this->at($s, '/suggestions'), ['json' => json_encode([['type' => 'publication', 'date' => '1596', 'title' => 'Mysterium cosmographicum',
        'parts' => [['heading' => 'Praefatio', 'pages' => 'pp. 3–6', 'extracts' => [['text' => 'Quid mundus']]], ['heading' => 'Cap. II']]]])]);
    $p = App\Models\Publication::withSuggestions()->sole();
    expect($p->parts->pluck('heading')->all())->toBe(['Praefatio', 'Cap. II'])
        ->and($p->parts->first()->locator)->toBe('pp. 3–6')
        ->and($p->extracts->first()->part_id)->toBe($p->parts->first()->id);
});

it('takes a place, with things to show there', function () {
    $s = $this->subject();
    $this->post($this->at($s, '/suggestions'), ['json' => json_encode([['type' => 'location', 'from' => '1600', 'to' => '1612', 'place' => 'Prague', 'lat' => 50.1, 'lon' => 14.4,
        'parts' => [['heading' => 'The Carolinum']]]])]);
    $l = App\Models\Location::withSuggestions()->sole();
    expect($l->suggested)->toBeTruthy()->and($l->parts()->sole()->heading)->toBe('The Carolinum');
});
