@extends('layouts.app', ['title' => 'Sign in'])
@section('content')
<div class="narrow">
  <h1>Sign in</h1>
  <p>Enter your email and we'll send you a link. There is no password.</p>
  <form method="POST" action="{{ route('login') }}" class="stack">
    @csrf
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
    @error('email')<p class="err">{{ $message }}</p>@enderror
    <button>Send sign-in link</button>
  </form>
</div>
@endsection
