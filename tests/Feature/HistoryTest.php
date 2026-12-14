<?php

use App\Models\Change;
use App\Models\Letter;
use App\Models\Publication;

beforeEach(function () {
    $this->s = $this->subject();
});

it('restores a deleted book with its pictures, extracts and the letters inside it', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium cosmographicum']);
    $p->extracts()->create(['text' => 'Quid mundus', 'position' => 0]);
    $p->images()->create(['subject_id' => $this->s->id, 'link' => 'https://drive.vjbe.net/m.webp', 'caption' => 'Title page', 'position' => 1]);
    $l = $this->s->letters()->create(['year' => 1597, 'direction' => 'sent', 'correspondent' => 'Galileo', 'publication_id' => $p->id]);

    $this->delete($this->at($this->s, '/publications/'.$p->id))->assertSessionHas('undo');
    expect(Publication::find($p->id))->toBeNull()->and($l->fresh()->publication_id)->toBeNull();

    $c = Change::where('action', 'deleted')->sole();
    $this->get($this->at($this->s, '/history'))->assertOk()->assertSee('Deleted publication')->assertSee('Restore');
    $this->post($this->at($this->s, '/history/'.$c->id.'/undo'))->assertRedirect();

    $back = Publication::find($p->id);
    expect($back->title)->toBe('Mysterium cosmographicum')
        ->and($back->extracts()->pluck('text')->all())->toBe(['Quid mundus'])
        ->and($back->images()->pluck('link')->all())->toBe(['https://drive.vjbe.net/m.webp'])
        ->and($l->fresh()->publication_id)->toBe($p->id)
        ->and($c->fresh()->undone_at)->not->toBeNull()
        ->and(Change::where('action', 'restored')->count())->toBe(1);
    $this->post($this->at($this->s, '/history/'.$c->id.'/undo'))->assertSessionHas('status');
    expect(Publication::count())->toBe(1);
});

it('undoes an edit, and the undo can itself be undone', function () {
    $e = $this->s->events()->create(['year' => 1613, 'title' => 'Marries Susanna']);
    $e->update(['title' => 'Marries Susanna Reuttinger', 'note' => 'In Eferding']);
    $c = Change::where('action', 'updated')->sole();
    expect($c->fields)->toEqualCanonicalizing(['title', 'note']);

    $this->post($this->at($this->s, '/history/'.$c->id.'/undo'));
    expect($e->fresh()->title)->toBe('Marries Susanna')->and($e->fresh()->note)->toBeNull();
    $redo = Change::where('action', 'updated')->latest('id')->first();
    expect($redo->id)->not->toBe($c->id);
    $this->post($this->at($this->s, '/history/'.$redo->id.'/undo'));
    expect($e->fresh()->title)->toBe('Marries Susanna Reuttinger');
});

it('takes an addition away again, and leaves suggestions and reordering out', function () {
    $l = $this->s->letters()->create(['year' => 1599, 'direction' => 'sent', 'correspondent' => 'Mästlin']);
    $this->post($this->at($this->s, '/history/'.Change::where('action', 'created')->sole()->id.'/undo'));
    expect(Letter::find($l->id))->toBeNull();

    Change::query()->delete();
    $s = (new App\Models\Quote)->forceFill(['subject_id' => $this->s->id, 'year' => 1600, 'text' => 'x', 'suggested' => true]);
    $s->save();
    $s->forceFill(['position' => 3])->save();
    $s->delete();
    expect(Change::count())->toBe(0);
});


it('counts a confirmed suggestion as added', function () {
    $q = (new App\Models\Quote)->forceFill(['subject_id' => $this->s->id, 'year' => 1600, 'text' => 'x', 'suggested' => true]);
    $q->save();
    $this->post($this->at($this->s, '/quotes/'.$q->id.'/confirm'));
    expect(Change::sole()->action)->toBe('created');
});

it('removes a part, extract or picture at once, and puts it back where it was on undo', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium']);
    $part = $p->parts()->create(['heading' => 'Praefatio', 'position' => 1]);
    $x = $p->extracts()->create(['text' => 'Quid mundus', 'position' => 1, 'part_id' => $part->id]);
    $img = $p->images()->create(['subject_id' => $this->s->id, 'link' => 'https://drive.vjbe.net/m.webp', 'caption' => 'Solids', 'position' => 1, 'part_id' => $part->id]);
    $at = fn ($path) => $this->at($this->s, "/publications/{$p->id}/{$path}");
    $this->get($at('edit'))->assertSee('data-remove=', false)->assertSee($at('parts/'.$part->id).'"', false)->assertDontSee('[remove]', false);

    // the part: what was in it stays with the book, and goes back into it
    $undo = $this->deleteJson($at('parts/'.$part->id))->assertOk()->json('undo');
    expect($p->parts()->count())->toBe(0)->and($x->fresh()->part_id)->toBeNull()->and($img->fresh()->part_id)->toBeNull();
    $this->get($this->at($this->s, '/history'))->assertSee('Removed part from publication')->assertSee('Mysterium · Praefatio');
    $this->postJson($undo)->assertOk();
    expect($p->parts()->sole()->id)->toBe($part->id)->and($x->fresh()->part_id)->toBe($part->id)->and($img->fresh()->part_id)->toBe($part->id);
    $this->postJson($undo)->assertStatus(409); // only once

    foreach (['extracts' => $x, 'images' => $img] as $kind => $item) {
        $undo = $this->deleteJson($at($kind.'/'.$item->id))->assertOk()->json('undo');
        expect($item->fresh())->toBeNull();
        $this->post($undo)->assertRedirect(); // from the History page
        expect($item->fresh()->getAttributes())->toEqual($item->getAttributes() + $item->fresh()->getAttributes());
    }
    $this->deleteJson($at('images/999'))->assertNotFound();
    $this->deleteJson($this->at($this->subject(), "/publications/{$p->id}/extracts/{$x->id}"))->assertNotFound(); // another timeline
    $this->deleteJson($this->at($this->s, '/quotes/1/extracts/1'))->assertNotFound();

    // once the book itself is gone, there is nothing to put it back into
    $undo = $this->deleteJson($at('extracts/'.$x->id))->json('undo');
    $p->delete();
    $this->postJson($undo)->assertStatus(409);
    $this->get($this->at($this->s, '/history'))->assertOk();
});

it('restores an entry whose reference, person or place has been deleted since', function () {
    $ref = App\Models\Source::findOrAdd($this->s, 'KGW 13');
    $l = $this->s->letters()->create(['year' => 1597, 'direction' => 'sent', 'correspondent' => 'Galileo', 'correspondent_place' => 'Padua',
        'source_id' => $ref->id, 'source_locator' => 'p. 5']);
    $l->images()->create(['subject_id' => $this->s->id, 'link' => 'https://drive.vjbe.net/m.webp', 'source_id' => $ref->id, 'source_locator' => 'pl. 2']);
    $l->delete();
    $ref->delete();
    $this->s->people()->delete();
    $this->s->places()->delete();

    $this->post($this->at($this->s, '/history/'.Change::where('action', 'deleted')->sole()->id.'/undo'))->assertRedirect();
    $back = Letter::sole();
    expect($back->id)->toBe($l->id)->and($back->source_id)->toBeNull()->and($back->source_locator)->toBeNull()
        ->and($back->person->name)->toBe('Galileo')
        ->and($back->whereabouts()->name)->toBe('Padua')
        ->and($back->images()->sole()->source_id)->toBeNull()
        ->and(Change::where('action', 'updated')->count())->toBe(0);
});

it('undoes an edit whose old reference has been deleted since', function () {
    $ref = App\Models\Source::findOrAdd($this->s, 'KGW 13');
    $q = $this->s->quotes()->create(['year' => 1600, 'text' => 'old', 'source_id' => $ref->id, 'source_locator' => 'p. 5']);
    $q->update(['text' => 'new', 'source_id' => null, 'source_locator' => null]);
    $ref->delete();
    $this->post($this->at($this->s, '/history/'.Change::where('action', 'updated')->sole()->id.'/undo'))->assertRedirect();
    expect($q->fresh())->text->toBe('old')->source_id->toBeNull()->source_locator->toBeNull();
});
