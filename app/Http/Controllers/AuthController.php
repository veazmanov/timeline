<?php

namespace App\Http\Controllers;

use App\Mail\LoginLink;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Passwordless sign-in. Only addresses in TIMELINE_EDITORS get a link; everyone sees the same reply.
 * The link opens a page with a button, so mail scanners that prefetch links cannot use it up.
 */
class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function send(Request $request)
    {
        $email = strtolower(trim($request->validate(['email' => ['required', 'email', 'max:255']])['email']));

        if (User::isEditor($email)) {
            $user = User::firstOrCreate(['email' => $email]);
            $nonce = Str::random(40);
            $user->forceFill(['login_token' => hash('sha256', $nonce)])->save();
            $minutes = config('timeline.link_minutes');
            $url = URL::temporarySignedRoute('login.link', now()->addMinutes($minutes), ['user' => $user->id, 'nonce' => $nonce]);
            Mail::to($email)->send(new LoginLink($url, $minutes));
        }

        return back()->with('status', "If {$email} can edit here, a sign-in link is on its way.");
    }

    public function confirm(Request $request, User $user)
    {
        return view('auth.confirm', ['email' => $user->email]);
    }

    public function consume(Request $request, User $user)
    {
        $nonce = (string) $request->query('nonce');
        if (! $user->login_token || ! hash_equals($user->login_token, hash('sha256', $nonce)) || ! User::isEditor($user->email)) {
            return redirect()->route('login')->withErrors(['email' => 'That link has already been used. Ask for a new one.']);
        }
        $user->forceFill(['login_token' => null])->save();
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
