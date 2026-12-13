<?php

use App\Mail\LoginLink;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

it('emails a sign-in link to editors', function () {
    Mail::fake();
    $this->post('/login', ['email' => 'Editor@Example.com'])->assertRedirect()->assertSessionHas('status');
    Mail::assertSent(LoginLink::class, fn ($m) => $m->hasTo('editor@example.com'));
    expect(User::where('email', 'editor@example.com')->exists())->toBeTrue();
});

it('sends nothing to strangers but says the same thing', function () {
    Mail::fake();
    $this->post('/login', ['email' => 'someone@example.com'])->assertSessionHas('status');
    Mail::assertNothingSent();
    expect(User::count())->toBe(0);
});

function linkFor(): string
{
    Mail::fake();
    test()->post('/login', ['email' => 'editor@example.com']);
    $url = null;
    Mail::assertSent(LoginLink::class, function ($m) use (&$url) { $url = $m->url; return true; });

    return $url;
}

it('signs in with the link once, via a button', function () {
    $url = linkFor();
    $this->get($url)->assertOk()->assertSee('Sign in as');
    $this->assertGuest(); // opening the link alone does not sign in
    $this->post($url)->assertRedirect(route('home'));
    $this->assertAuthenticated();

    auth()->logout();
    $this->post($url)->assertRedirect(route('login'));
    $this->assertGuest();
});

it('puts the link in the email exactly as signed', function () {
    $url = linkFor();
    expect($url)->toContain('&');
    $body = (new LoginLink($url, 30))->render();
    expect($body)->toContain($url)->not->toContain('&amp;');

    // and the link, copied from the email, works
    preg_match('#https?://\\S+#', $body, $m);
    $this->get($m[0])->assertOk();
});

it('rejects a tampered or expired link', function () {
    $url = linkFor();
    $this->post($url.'x')->assertForbidden();
    $this->travel(31)->minutes();
    $this->post($url)->assertForbidden();
    $this->assertGuest();
});

it('stops working when the address is removed from the editors', function () {
    $url = linkFor();
    config(['timeline.editors' => []]);
    $this->post($url)->assertRedirect(route('login'));
    $this->assertGuest();
});
