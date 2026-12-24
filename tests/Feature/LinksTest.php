<?php

use App\Models\Subject;

it('starts a timeline at a fresh private link, without signing in', function () {
    $this->get('/')->assertOk()->assertSee('Start a timeline')->assertDontSee('Sign in');
    $r = $this->post('/t', ['name' => 'Tycho Brahe']);
    $s = Subject::firstOrFail();
    $r->assertRedirect("/t/{$s->code}/edit")->assertSessionHas('status');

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

it('keeps timelines unlisted by default', function () {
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
    $this->withSession([$guard->getName() => 1])->get($this->at($s, '/edit'))->assertOk();
});

it('serves its own base map, so the default needs no outside map service', function () {
    foreach (['land', 'lakes', 'rivers', 'borders'] as $layer) {
        $geo = json_decode(file_get_contents(public_path("geo/{$layer}.json")), true);
        expect($geo['type'])->toBe('FeatureCollection')->and($geo['features'])->not->toBeEmpty();
    }
    $s = $this->subject();
    expect($s->basemap)->toBe('natural')->and($s->toTimeline())->toHaveKeys(['geoBase', 'geoVersion']);
});

it('gives every timeline a view-only link that shows the presentation and never the edit link', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    $s = $this->subject();
    expect($s->view_code)->toMatch('/^[a-km-np-z2-9]{10}$/')->not->toBe($s->code);
    $s->locations()->create(['place' => 'Linz', 'lat' => 48.3, 'lon' => 14.3, 'start_year' => 1612, 'end_year' => 1626, 'label' => 'right', 'note' => 'PRIVATE NOTE']);
    $p = $s->publications()->create(['year' => 1619, 'title' => 'Harmonices mundi']);
    $img = $p->images()->create(['subject_id' => $s->id, 'path' => "images/{$s->id}/h.jpg", 'position' => 1]);
    Illuminate\Support\Facades\Storage::disk('local')->put("images/{$s->id}/h.jpg", 'jpeg');

    $html = $this->get("/v/{$s->view_code}")->assertOk()->getContent();
    expect($html)->not->toContain($s->code)                  // not in links, photo URLs or the browser's remembered list
        ->not->toContain('>Edit</a>')->not->toContain('>Present</a>')
        ->toContain(str_replace('/', '\\/', "/v/{$s->view_code}/images/{$img->id}")) // as written in the page's JSON
        ->toContain('"editing":false')->toContain('"editUrls":null');

    $this->get("/v/{$s->view_code}/images/{$img->id}")->assertOk();
    $this->get("/v/{$s->code}")->assertNotFound();           // the edit code is not a view code
    $this->get("/t/{$s->view_code}")->assertNotFound();      // and the view code can't edit
    $this->post("/t/{$s->view_code}/letters", ['year' => 1600])->assertNotFound();

    $this->get("/t/{$s->code}/settings")->assertSee("/v/{$s->view_code}")->assertSee('View-only link');
});

it('lists only opted-in presentations and preserves their view links after unlisting', function () {
    $s = $this->subject(['name' => 'Public example']);
    $other = $this->subject(['name' => 'Private example']);
    $settings = route('subjects.update', $s);
    $view = route('subjects.view', $s);
    $fields = ['name' => $s->name, 'basemap' => 'natural'];

    $this->get(route('subjects.edit', $s))->assertOk()->assertSee('name="is_public"', false);
    $this->put($settings, $fields + ['is_public' => '1'])->assertSessionHasNoErrors();
    $this->get('/')->assertSee($s->name)->assertSee($view)
        ->assertDontSee($s->code)->assertDontSee($other->name)->assertDontSee($other->view_code);
    $this->put($settings, $fields + ['is_public' => '0'])->assertSessionHasNoErrors();
    $this->get('/')->assertDontSee($view)->assertDontSee($s->name);
    $this->get($view)->assertOk()->assertDontSee($s->code);
});
