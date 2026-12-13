<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- Timeline links are private keys: other sites only ever see the bare origin, never /t/{code}.
     Our own pages still get the full address, which Laravel needs to send you back to a form with its errors.
     (Not no-referrer: OpenStreetMap's tile servers refuse requests without one.) --}}
<meta name="referrer" content="strict-origin-when-cross-origin">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
@stack('head')
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="@yield('body-class')">
<header class="top">
  <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
  <nav>
    @yield('nav')
  </nav>
</header>
@if (session('status'))
  <p class="flash" role="status">{{ session('status') }}</p>
@endif
<main>
@yield('content')
</main>
@isset($subject)
@if ($subject->exists && ! ($viewOnly ?? false))
<script>
// Remember this timeline in this browser, so the home page can list it. Nothing is sent anywhere.
try {
  const k = 'timelines', t = JSON.parse(localStorage.getItem(k) || '[]').filter(x => x.code !== @json($subject->code));
  t.unshift({ code: @json($subject->code), name: @json($subject->name), url: @json(route('subjects.show', $subject)) });
  localStorage.setItem(k, JSON.stringify(t.slice(0, 50)));
} catch (e) {}
</script>
@endif
@endisset
<script src="{{ asset('js/lightbox.js') }}?v={{ filemtime(public_path('js/lightbox.js')) }}"></script>
<script src="{{ asset('js/forms.js') }}?v={{ filemtime(public_path('js/forms.js')) }}"></script>
@stack('scripts')
</body>
</html>
