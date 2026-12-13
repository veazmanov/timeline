<?php

it('shows a timeline to anyone with the link', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $s->letters()->create(['year' => 1599, 'month' => 4, 'direction' => 'sent', 'correspondent' => 'Mästlin']);
    $s->quotes()->create(['year' => 1600, 'text' => 'He left Graz.'] + $this->cites($s, 'Author, Book, 3.', 'Author, Book (Place, 2000).'));

    $this->get($this->at($s))->assertOk()->assertSee('tl-data', false)->assertSee('Graz')->assertSee('editUrls', false);
    $this->get($this->at($s, '/edit'))->assertOk()->assertSee('Apr 1599')->assertSee('To Mästlin')->assertSee('Author, Book, 3')
        ->assertSee($this->at($s, '/letters/'), false);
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

it('404s for unknown types', function () {
    $s = $this->subject();
    $this->get($this->at($s, '/diaries/new'))->assertNotFound();
});

it('shows stays with the same dates as one entry, names in a row, with one line of edit links', function () {
    $s = $this->subject();
    foreach (['Leonberg' => 'Moved here.', 'Adelberg' => 'School.', 'Maulbronn' => null] as $place => $note) {
        $s->locations()->create(['place' => $place, 'lat' => 48.8, 'lon' => 9.0, 'start_year' => 1575, 'end_year' => 1589,
            'label' => 'right', 'note' => $note] + $this->cites($s, 'Knobloch, p. 17'));
    }
    $s->locations()->create(['place' => 'Tübingen', 'lat' => 48.5, 'lon' => 9.05, 'start_year' => 1589, 'end_year' => 1594, 'label' => 'right']);

    $html = $this->get($this->at($s, '/edit'))->assertOk()
        ->assertSeeInOrder(['Leonberg, Adelberg, Maulbronn', 'Leonberg.', 'Moved here.', 'Adelberg.', 'School.', 'Edit:', 'Tübingen'])
        ->getContent();
    expect(substr_count($html, '1575 – 1589'))->toBe(1)
        ->and(substr_count($html, 'Knobloch, p. 17'))->toBe(1)
        ->and(substr_count($html, 'class="entry '))->toBe(2);
});

it('downloads the whole timeline as a .txt file', function () {
    $s = $this->subject(['name' => 'Johannes Kepler']);
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right', 'note' => "Taught at the\nseminary."] + $this->cites($s, 'Caspar, 50.'));
    $s->letters()->create(['year' => 1599, 'month' => 4, 'direction' => 'sent', 'correspondent' => 'Mästlin', 'summary' => 'On *Mysterium*.']);
    $p = $s->publications()->create(['year' => 1596, 'title' => 'Mysterium cosmographicum', 'title_translated' => 'The Cosmic Mystery']);
    $p->extracts()->create(['text' => 'Quid mundus', 'translation' => 'What the world', 'locator' => 'p. 3']);
    $s->quotes()->create(['year' => 1600, 'text' => 'He left <Graz>.'] + $this->cites($s, 'Author, Book, 3.', 'Author, Book (Place, 2000).'));

    $this->get($this->at($s, '/settings'))->assertSee($this->at($s, '/download.txt'), false);

    $r = $this->get($this->at($s, '/download.txt'))->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
        ->assertHeader('Content-Disposition', 'attachment; filename="johannes-kepler.txt"');
    $t = $r->getContent();
    expect($t)->toStartWith('Johannes Kepler')
        ->toContain("== 1594 ==")
        ->toContain("1594 – 1600 · Location: Graz\n    Taught at the\n    seminary.\n    Source: Caspar, 50")
        ->toContain('Apr 1599 · Letter: To Mästlin')
        ->toContain('Publication: Mysterium cosmographicum [The Cosmic Mystery]')
        ->toContain('“Quid mundus” — What the world (p. 3)')
        ->toContain('“He left <Graz>.”')
        ->toContain('Source: Author, Book (Place, 2000).')
        ->and(strpos($t, '1594'))->toBeLessThan(strpos($t, '1596'));
});

it('makes slides from the edit link only', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);

    $this->get($this->at($s, '/slides'))->assertOk()->assertSee('slides-slides', false)->assertSee('"slides":"slides"', false)
        ->assertSee('size: 1600px 900px', false)->assertDontSee('editUrls":{', false);
    $this->get($this->at($s, '/script'))->assertNotFound();
    $this->get($this->at($s, '/settings'))->assertSee($this->at($s, '/slides'), false);
    $this->get('/v/'.$s->view_code.'/slides')->assertNotFound();
});

it('links the slides and presenter view from the Present bar, but not on the view-only link', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $this->get($this->at($s))->assertSee('present-links', false)->assertSee($this->at($s, '/slides'), false);
    $this->get('/v/'.$s->view_code)->assertDontSee('present-links', false)->assertDontSee('/slides', false);
});

it('downloads just the secondary lit as a .txt file', function () {
    $s = $this->subject();
    $s->quotes()->create(['year' => 1600, 'text' => 'He left Graz.'] + $this->cites($s, 'Author, Book, 3.', 'Author, Book (Place, 2000).'));
    $s->quotes()->create(['year' => 1596, 'month' => 3, 'text' => 'The *Mysterium* appears.'] + $this->cites($s, 'Author, Book, 1.', 'Author, Book (Place, 2000).'));
    $r = $this->get($this->at($s, '/secondary-lit.txt'))->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8');
    expect($r->headers->get('Content-Disposition'))->toContain('-secondary-lit.txt');
    $t = $r->getContent();
    expect(strpos($t, 'Mysterium'))->toBeLessThan(strpos($t, 'He left Graz'))
        ->and($t)->toContain('Mar 1596')->toContain('— Author, Book')->toContain("Works cited\n-----------\nAuthor, Book (Place, 2000).");
    $this->get($this->at($s, '/settings'))->assertSee($this->at($s, '/secondary-lit.txt'), false);
});

it('gives the Edit map the switch for putting secondary lit in or out of the presentation', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $q = $s->quotes()->create(['year' => 1600, 'text' => 'He left Graz.', 'present' => true] + $this->cites($s, 'Author, Book, 3.', 'Author, Book (Place, 2000).'));
    $this->get($this->at($s, '/map'))->assertSee('presentUrl', false);
    $this->get($this->at($s))->assertDontSee('presentUrl', false);
    $this->postJson($this->at($s, '/quotes/'.$q->id.'/present'), ['on' => false])->assertOk()->assertJson(['present' => false]);
    expect($q->fresh()->present)->toBeFalse();
});

it('lets you edit a step straight from Present, and comes back to it', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $l = $s->letters()->create(['year' => 1599, 'direction' => 'sent', 'correspondent' => 'Mästlin', 'present' => true]);
    $this->get($this->at($s))->assertSee('quickEdit', false);
    $this->get('/v/'.$s->view_code)->assertDontSee('quickEdit', false);
    $this->get($this->at($s, '/letters/'.$l->id.'/edit?from=present'))->assertSee('Back to the presentation')
        ->assertSee('name="from" value="present"', false)->assertSee($this->at($s).'#letters'.$l->id, false);
    $this->put($this->at($s, '/letters/'.$l->id), ['year' => 1599, 'direction' => 'sent', 'person_id' => $l->person_id, 'from' => 'present', 'present' => 1])
        ->assertRedirect($this->at($s).'#letters'.$l->id);
});

it('has a presenter view on the edit link only, linked from the Present bar', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $this->get($this->at($s, '/presenter'))->assertOk()->assertSee('js/presenter.js', false)
        ->assertSee('"channel":"'.$s->view_code.'"', false);
    $this->get($this->at($s))->assertSee($this->at($s, '/presenter'), false)->assertSee('"channel":', false);
    $this->get('/v/'.$s->view_code)->assertDontSee('"channel":', false);
    $this->get('/v/'.$s->view_code.'/presenter')->assertNotFound();
});
