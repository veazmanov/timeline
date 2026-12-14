<?php

use App\Models\Extract;
use App\Models\Publication;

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
    expect(Extract::count())->toBe(0);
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

it('gives a book its contents, with extracts and pictures under its parts', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium cosmographicum']);
    $this->put(($this->u)('/publications/'.$p->id), ['year' => 1596, 'title' => 'Mysterium cosmographicum',
        'parts' => [
            ['key' => 'new:a', 'heading' => 'Praefatio', 'locator' => 'pp. 3–6'],
            ['key' => 'new:b', 'heading' => 'Cap. II: the five solids', 'caption' => 'The nested solids'],
            ['key' => 'new:c', 'heading' => ''], // blank: dropped
        ],
        'extracts' => [['text' => 'Quid mundus', 'part' => 'new:a'], ['text' => 'Whole-book passage', 'part' => '']],
        'image_links' => 'https://drive.vjbe.net/solids.webp The solids', 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons', 'image_links_part' => 'new:b',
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
