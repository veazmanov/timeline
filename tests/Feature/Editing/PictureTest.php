<?php

use App\Models\Entry;
use App\Models\Image;
use App\Models\Publication;
use App\Models\Source;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function photo(string $name): UploadedFile
{
    return new UploadedFile(base_path("tests/fixtures/{$name}"), $name, null, null, true);
}

it('refuses uploads: pictures are added by link only', function () {
    $this->get(($this->u)('/publications/new'))->assertDontSee('type="file"', false)->assertSee('name="image_links"', false);
    $this->post(($this->u)('/publications'), ['year' => 1609, 'title' => 'Astronomia nova', 'images' => [photo('title-page.jpg')]])
        ->assertSessionHasErrors('images');
    expect(Publication::count())->toBe(0);
});

/** A picture uploaded before uploads were switched off. */
function uploaded(Entry $entry, string $caption): Image
{
    $path = "images/{$entry->subject_id}/".uniqid().'.jpg';
    Storage::disk('local')->put($path, file_get_contents(base_path('tests/fixtures/title-page.jpg')));

    return $entry->images()->create(['subject_id' => $entry->subject_id, 'path' => $path, 'caption' => $caption, 'position' => 1]);
}

it('still serves earlier uploads through the private link, and deletes their files with the entry', function () {
    Storage::fake('local');
    $p = $this->s->publications()->create(['year' => 1609, 'title' => 'Astronomia nova', 'title_translated' => 'New Astronomy']);
    $img = uploaded($p, 'Title page');

    $this->get($img->url())->assertOk();
    $other = $this->subject(['name' => 'Tycho Brahe']);
    $this->get("/t/{$other->code}/images/{$img->id}")->assertNotFound();
    expect($this->s->fresh()->toTimeline()['tracks']['publications'][0]['images'][0]['caption'])->toBe('Title page');

    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1609, 'month' => '', 'title' => 'Astronomia nova',
        'captions' => [$img->id => 'Title page, Prague 1609']])->assertSessionHasNoErrors();
    expect($img->fresh()->caption)->toBe('Title page, Prague 1609');

    $this->delete(($this->u)("/publications/{$p->id}"));
    Storage::disk('local')->assertMissing($img->path);
    expect(Image::count())->toBe(0);
});

it('removes a timeline\'s uploaded files when the timeline is deleted', function () {
    Storage::fake('local');
    $l = $this->s->letters()->create(['year' => 1613, 'direction' => 'sent', 'correspondent' => 'X']);
    $path = uploaded($l, 'Letter')->path;
    $this->delete(($this->u)(), ['confirm' => 'delete']);
    Storage::disk('local')->assertMissing($path);
});

it('makes every picture openable full screen', function () {
    $p = $this->s->publications()->create(['year' => 1596, 'title' => 'Mysterium']);
    $p->images()->create(['subject_id' => $this->s->id, 'link' => 'https://drive.vjbe.net/m.webp', 'caption' => 'Title page', 'position' => 1]);
    $this->get(($this->u)('/edit'))->assertSee('data-gallery', false)->assertSee('data-zoom', false)->assertSee('js/lightbox.js', false);
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('data-zoom', false);
    $this->get(($this->u)())->assertSee('js/lightbox.js', false);
});

it('adds images by link, with a caption after a space, and leaves the linked file alone when removed', function () {
    Storage::fake('local');
    $this->post(($this->u)('/publications'), ['year' => 1596, 'title' => 'Mysterium cosmographicum',
        'image_links' => "https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp Title page of the Mysterium\nhttps://drive.vjbe.net/solids.webp The nested solids", 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])
        ->assertSessionHasNoErrors();
    $p = Publication::firstOrFail();
    expect($p->images->map->only(['link', 'caption'])->all())->toBe([
        ['link' => 'https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp', 'caption' => 'Title page of the Mysterium'],
        ['link' => 'https://drive.vjbe.net/solids.webp', 'caption' => 'The nested solids'],
    ]);
    expect($this->s->fresh()->toTimeline()['tracks']['publications'][0]['images'][0]['url'])
        ->toBe('https://drive.vjbe.net/2026-12-13-kepler-mysterium.webp');
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('https://drive.vjbe.net/solids.webp');

    $this->deleteJson(($this->u)("/publications/{$p->id}/images/{$p->images->last()->id}"))->assertOk();
    expect($p->fresh()->images)->toHaveCount(1);

    $this->post(($this->u)('/publications'), ['year' => 1596, 'title' => 'X', 'image_links' => 'drive.vjbe.net/no-scheme.webp', 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])
        ->assertSessionHasErrors('image_links');
});

it('reorders pictures for the slideshow', function () {
    $this->post(($this->u)('/publications'), ['year' => 1596, 'title' => 'Mysterium',
        'image_links' => "https://drive.vjbe.net/a.webp A\nhttps://drive.vjbe.net/b.webp B\nhttps://drive.vjbe.net/c.webp C", 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])->assertSessionHasNoErrors();
    $p = Publication::firstOrFail();
    [$a, $b, $c] = $p->images->pluck('id')->all();
    $this->get(($this->u)("/publications/{$p->id}/edit"))->assertSee('name="order[]"', false)->assertSee('data-move="-1"', false);

    $this->put(($this->u)("/publications/{$p->id}"), ['year' => 1596, 'title' => 'Mysterium', 'order' => [$c, $a, $b],
        'image_links' => 'https://drive.vjbe.net/d.webp D', 'image_links_source' => 'new', 'image_links_source_short' => 'Wikimedia Commons'])->assertSessionHasNoErrors();
    expect($p->fresh()->images->pluck('caption')->all())->toBe(['C', 'A', 'B', 'D'])
        ->and(collect($this->s->fresh()->toTimeline()['tracks']['publications'][0]['images'])->pluck('caption')->all())->toBe(['C', 'A', 'B', 'D']);
});

it('takes a picture as a bare link; a caption and a source are optional, and the source is shown with it', function () {
    $e = $this->s->events()->create(['year' => 1613, 'title' => 'Marries Susanna']);
    $url = ($this->u)('/events/'.$e->id);
    // a bare link, dots and all, as the form sends it: no caption, no source
    $comet = 'https://drive.vjbe.net/2026-12-14-von-einem-schrecklichen-vnd-wunderbarlichen-cometen-so-sich-den-dienstag-nach-martini-dieses-lauffenden-m.-d.-lxxvij.-jahrs-am-himmel-erzeiget-hat-grayscale.webp';
    $blank = ['image_links_source' => '', 'image_links_source_short' => '', 'image_links_source_full' => '', 'image_links_locator' => ''];
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_links' => $comet] + $blank)->assertSessionHasNoErrors();
    expect($e->fresh()->images->sole()->only(['link', 'caption', 'source_id']))->toBe(['link' => $comet, 'caption' => null, 'source_id' => null]);
    $this->get($url.'/edit')->assertOk()->assertSee($comet)->assertDontSee('Needs a');
    $this->get(($this->u)())->assertOk();
    // "New reference" left blank is no reference; just a full citation names it
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_links' => $comet, 'image_links_source' => 'new'] + $blank)->assertSessionHasNoErrors();
    expect($this->s->sources()->count())->toBe(0);
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_links' => $comet, 'image_links_source' => 'new', 'image_links_source_full' => 'Merian, 1649.'] + $blank)->assertSessionHasNoErrors();
    expect($this->s->sources()->sole()->short)->toBe('Merian, 1649.');
    $e->images()->delete();

    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_links' => 'https://drive.vjbe.net/eferding.webp Eferding church',
        'image_links_source' => 'new', 'image_links_source_short' => 'Merian, *Topographia Austriae*', 'image_links_locator' => 'plate 12'])->assertSessionHasNoErrors();
    $img = $e->fresh()->images->sole();
    expect($img->caption)->toBe('Eferding church')->and($img->citation())->toBe('Merian, *Topographia Austriae*, plate 12');
    expect(collect($this->s->fresh()->toTimeline()['tracks']['events'])->first()['images'][0]['source'])->toBe('Merian, *Topographia Austriae*, plate 12');

    // a saved picture's source can be changed (to another of this timeline's references only), or taken off
    $other = Source::findOrAdd($this->s, 'Wikimedia Commons');
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_sources' => [$img->id => $other->id], 'image_locators' => [$img->id => '']]);
    expect($img->fresh()->citation())->toBe('Wikimedia Commons');
    $this->put($url, ['year' => 1613, 'title' => 'Marries Susanna', 'image_sources' => [$img->id => '']])->assertSessionHasNoErrors();
    expect($img->fresh()->source_id)->toBeNull();
    expect($other->fresh()->uses())->toBe(0); // (images count as uses too)
    $img->update(['source_id' => $other->id]);
    expect($other->fresh()->uses())->toBe(1);
});
