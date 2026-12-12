@extends('layouts.app', ['title' => 'Sign in'])
@section('content')
<div class="narrow">
  <h1>Sign in</h1>
  <p>Sign in as <strong>{{ $email }}</strong>?</p>
  {{-- A button, not an automatic sign-in, so mail scanners that open links can't use it up. --}}
  <form method="POST" action="{{ request()->fullUrl() }}">
    @csrf
    <button>Sign in</button>
  </form>
</div>
@endsection
