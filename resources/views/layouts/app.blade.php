<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
@stack('head')
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="@yield('body-class')">
<header class="top">
  <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
  <nav>
    @yield('nav')
    @auth
      <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button class="link">Sign out</button></form>
    @else
      <a href="{{ route('login') }}">Sign in</a>
    @endauth
  </nav>
</header>
@if (session('status'))
  <p class="flash" role="status">{{ session('status') }}</p>
@endif
<main>
@yield('content')
</main>
@stack('scripts')
</body>
</html>
