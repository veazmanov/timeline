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

it('has the Edit link and the secondary-lit switch in the Present bar, and no slides, intro or presenter view', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $this->get($this->at($s))->assertSee('present-links', false)->assertSee('id="quotes-on"', false)->assertSee($this->at($s, '/edit'), false);
    $this->get('/v/'.$s->view_code)->assertSee('id="quotes-on"', false)->assertDontSee($this->at($s, '/edit'), false);
    foreach (['/slides', '/presenter', '/script', '/intro'] as $gone) {
        $this->get($this->at($s, $gone))->assertNotFound();
    }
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
    $this->get($this->at($s))->assertSee('"presentUrl":null', false);
    $this->postJson($this->at($s, '/quotes/'.$q->id.'/present'), ['on' => false])->assertOk()->assertJson(['present' => false]);
    expect($q->fresh()->present)->toBeFalse();
});

it('lets you edit a step straight from Present, and comes back to it', function () {
    $s = $this->subject();
    $s->locations()->create(['place' => 'Graz', 'lat' => 47.07, 'lon' => 15.44, 'start_year' => 1594, 'end_year' => 1600, 'label' => 'right']);
    $l = $s->letters()->create(['year' => 1599, 'direction' => 'sent', 'correspondent' => 'Mästlin', 'present' => true]);
    $this->get($this->at($s))->assertSee('edit?from=present', false);
    $this->get('/v/'.$s->view_code)->assertDontSee('/edit', false);
    $this->get($this->at($s, '/letters/'.$l->id.'/edit?from=present'))->assertSee('Back to the presentation')
        ->assertSee('name="from" value="present"', false)->assertSee($this->at($s).'#letters'.$l->id, false);
    $this->put($this->at($s, '/letters/'.$l->id), ['year' => 1599, 'direction' => 'sent', 'person_id' => $l->person_id, 'from' => 'present', 'present' => 1])
        ->assertRedirect($this->at($s).'#letters'.$l->id);
});

it('sets the default for secondary lit in the presentation in Settings', function () {
    $s = $this->subject();
    $this->put($this->at($s), ['name' => $s->name, 'basemap' => $s->basemap ?? 'natural', 'present_quotes' => '0'])->assertSessionHasNoErrors();
    expect($s->fresh()->present_quotes)->toBeFalse();
    $this->get($this->at($s, '/settings'))->assertSee('name="present_quotes" value="1" >', false);
    $this->put($this->at($s), ['name' => $s->name, 'basemap' => $s->basemap ?? 'natural', 'present_quotes' => '1']);
    expect($s->fresh()->present_quotes)->toBeTrue();
});

it('has the Ottoman Empire c. 1600 on the map, with the Kingdom of Hungary between it and Austria', function () {
    $states = collect(json_decode(file_get_contents(public_path('geo/borders1600.json')), true)['features'])->keyBy('properties.name');
    $within = function (string $name, float $lon, float $lat) use ($states) { // ray casting over every ring
        $g = $states[$name]['geometry'];
        $in = false;
        foreach ($g['type'] === 'Polygon' ? [$g['coordinates']] : $g['coordinates'] as $poly) {
            foreach ($poly as $ring) {
                for ($i = 0, $j = count($ring) - 1; $i < count($ring); $j = $i++) {
                    [[$x1, $y1], [$x2, $y2]] = [$ring[$i], $ring[$j]];
                    if (($y1 > $lat) !== ($y2 > $lat) && $lon < ($x2 - $x1) * ($lat - $y1) / ($y2 - $y1) + $x1) {
                        $in = ! $in;
                    }
                }
            }
        }

        return $in;
    };
    foreach ($states as $name => $state) {
        [$lat, $lon] = $state['properties']['at'];
        expect($within($name, $lon, $lat))->toBeTrue("Label outside {$name}");
    }
    expect($states['Ottoman Empire']['properties']['ottoman'])->toBeTrue();
    foreach (['Buda' => [19.05, 47.5], 'Eger' => [20.37, 47.9], 'Szigetvár' => [17.81, 46.05], 'Istanbul' => [28.9, 41.05], 'Cairo' => [31.2, 30.0]] as $at) {
        expect($within('Ottoman Empire', ...$at))->toBeTrue();
    }
    foreach (['Győr' => [17.6, 47.65], 'Veszprém' => [17.91, 47.09], 'Košice' => [21.25, 48.7]] as $at) {
        expect($within('Kingdom of Hungary', ...$at))->toBeTrue()->and($within('Ottoman Empire', ...$at))->toBeFalse();
    }
    expect($within('Holy Roman Empire', 15.44, 47.07))->toBeTrue()->and($within('Venice', 24.9, 35.2))->toBeTrue(); // Graz, Crete
});

it('opens Present on a view that holds the whole Holy Roman Empire', function () {
    preg_match('/EMPIRE = L\.latLngBounds\(\[([\d.]+), ([\d.]+)\], \[([\d.]+), ([\d.]+)\]\)/', file_get_contents(public_path('js/timeline.js')), $m);
    [, $south, $west, $north, $east] = array_map('floatval', $m);
    $empire = collect(json_decode(file_get_contents(public_path('geo/borders1600.json')), true)['features'])->firstWhere('properties.hre', true);
    $points = collect($empire['geometry']['coordinates'])->flatten()->chunk(2)->map->values();
    expect($points->min(0))->toBeGreaterThan($west)->and($points->max(0))->toBeLessThan($east)
        ->and($points->min(1))->toBeGreaterThan($south)->and($points->max(1))->toBeLessThan($north);
});
