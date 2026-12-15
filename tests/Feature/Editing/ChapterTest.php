<?php

it('groups entries under undated chapter titles without adding presentation steps', function () {
    $this->get(($this->u)('/chapters/new'))->assertOk()->assertSee('Heading');
    foreach ([3 => 'Before', 4 => 'Inside', 6 => 'Last month', 7 => 'After'] as $month => $title) {
        $this->s->publications()->create(compact('month', 'title') + ['year' => 1600]);
    }
    $this->post(($this->u)('/chapters'), ['title' => 'A new beginning', 'start_year' => 1600, 'start_month' => 4, 'end_year' => 1600, 'end_month' => 6])->assertSessionHasNoErrors();
    $this->post(($this->u)('/chapters'), ['title' => 'Future work', 'start_year' => 1601, 'end_year' => 1601])->assertSessionHasNoErrors();
    $this->get(route('subjects.entries', $this->s))->assertOk()->assertSeeInOrder(['Before', '<h2>A new beginning</h2>', 'Inside', 'Last month', 'chapter-end', 'After', '<h2>Future work</h2>'], false);
    $this->get('/v/'.$this->s->view_code)->assertOk()->assertSee('A new beginning')->assertDontSee($this->s->code);
    $data = $this->s->fresh()->toTimeline();
    expect($data['tracks'])->not->toHaveKey('chapters')
        ->and($data['chapters'][0]['b'])->toEqual($data['tracks']['publications'][3]['a']);
});

it('edits headings only on their own timeline and keeps entries when removing a chapter', function () {
    $fields = ['title' => 'Early years', 'start_year' => 1590, 'end_year' => 1600];
    $chapter = $this->s->chapters()->create($fields);
    $book = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium']);
    $url = ($this->u)('/chapters/'.$chapter->id);
    $this->get($url.'/edit')->assertOk()->assertSee('Early years');
    $this->delete($this->at($this->subject(), '/chapters/'.$chapter->id))->assertNotFound();
    $this->put($url, ['title' => 'In Graz'] + $fields)->assertSessionHasNoErrors();
    expect($chapter->fresh()->title)->toBe('In Graz');
    $this->delete($url)->assertRedirect();
    expect($chapter->fresh())->toBeNull()->and($book->fresh())->not->toBeNull();
});

it('rejects invalid and overlapping periods', function () {
    $url = ($this->u)('/chapters');
    $fields = ['title' => 'Prague', 'start_year' => 1600, 'end_year' => 1612];
    $this->post($url, ['end_year' => 1599] + $fields)->assertSessionHasErrors('end_year');
    $this->post($url, $fields)->assertSessionHasNoErrors();
    $this->post($url, ['start_year' => 1612, 'end_year' => 1615] + $fields)->assertSessionHasNoErrors();
    $this->post($url, ['start_year' => 1611, 'end_year' => 1615] + $fields)->assertSessionHasErrors('start_year');
});
