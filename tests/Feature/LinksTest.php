<?php

use App\Models\Subject;

it('starts a timeline at a fresh private link, without signing in', function () {
    $this->get('/')->assertOk()->assertSee('Start a timeline')->assertDontSee('Sign in');
    $r = $this->post('/t', ['name' => 'Tycho Brahe']);
    $s = Subject::firstOrFail();
    $r->assertRedirect("/t/{$s->code}/list")->assertSessionHas('status');

    expect($s->code)->toMatch('/^[a-km-np-z2-9]{10}$/')
        ->and($s->basemap)->toBe('natural');
    $this->post('/t', ['name' => ''])->assertSessionHasErrors('name');
});

it('gives every timeline its own code', function () {
    $codes = collect(range(1, 20))->map(fn ($i) => $this->subject(['name' => "P{$i}"])->code);
    expect($codes->unique())->toHaveCount(20);
});

it('only opens a timeline with the exact code', function () {
    $s = $this->subject();
    $this->get($this->at($s))->assertOk();
    $this->get('/t/'.strtoupper($s->code))->assertNotFound();
    $this->get('/t/'.substr($s->code, 0, 9))->assertNotFound();
    $this->get('/t/nothinghere')->assertNotFound();
});

it('does not list timelines anywhere public', function () {
    $s = $this->subject(['name' => 'Maria Cunitz']);
    $this->get('/')->assertDontSee($s->code)->assertDontSee('Maria Cunitz');
});

it('shows the private link in settings and keeps links out of referrers and search engines', function () {
    $s = $this->subject();
    $this->get($this->at($s, '/settings'))->assertOk()->assertSee(url("/t/{$s->code}"))
        ->assertSee('name="referrer" content="strict-origin-when-cross-origin"', false)->assertSee('name="robots" content="noindex"', false);
});

it('lists all links for whoever runs the server', function () {
    $s = $this->subject();
    $this->artisan('timeline:links')->expectsOutputToContain($s->code)->assertSuccessful();
});

it('ignores sign-in cookies and sessions left over from when the app had accounts', function () {
    config(['session.driver' => 'database']);
    $s = $this->subject();
    $guard = \Illuminate\Support\Facades\Auth::guard();

    $this->withCookie($guard->getRecallerName(), '1|oldtoken|oldhash')->get($this->at($s))->assertOk();
    $this->withSession([$guard->getName() => 1])->get($this->at($s, '/list'))->assertOk();
});

it('serves its own base map, so the default needs no outside map service', function () {
    foreach (['land', 'lakes', 'rivers', 'borders'] as $layer) {
        $geo = json_decode(file_get_contents(public_path("geo/{$layer}.json")), true);
        expect($geo['type'])->toBe('FeatureCollection')->and($geo['features'])->not->toBeEmpty();
    }
    $s = $this->subject();
    expect($s->basemap)->toBe('natural')->and($s->toTimeline())->toHaveKeys(['geoBase', 'geoVersion']);
});
