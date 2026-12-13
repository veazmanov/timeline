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
