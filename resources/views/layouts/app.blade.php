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
<script>
// Light or dark, chosen per browser (Auto follows the system). Set before the page draws, so it never flashes.
(() => {
  const key = 'theme', system = matchMedia('(prefers-color-scheme: dark)');
  const get = () => { try { return localStorage.getItem(key) || 'auto'; } catch (e) { return 'auto'; } };
  const apply = () => {
    const choice = get(), el = document.documentElement;
    el.dataset.theme = choice === 'auto' ? (system.matches ? 'dark' : 'light') : choice;
    el.dataset.themeChoice = choice;
  };
  apply();
  system.addEventListener?.('change', apply);
  window.Theme = { get, set(choice) { try { localStorage.setItem(key, choice); } catch (e) {} apply(); document.dispatchEvent(new Event('themechange')); } };
})();
</script>
@stack('head')
@foreach (['css/app.css', 'css/timeline.css', 'css/reading.css', 'css/controls.css', 'css/responsive.css'] as $file)
    <link rel="stylesheet" href="{{ asset($file) }}?v={{ filemtime(public_path($file)) }}">
@endforeach
</head>
<body class="@yield('body-class')">
<header class="top">
  <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
  <nav>
    @yield('nav')
  </nav>
  <button type="button" class="theme-toggle" id="theme-toggle" title="Light or dark, for this browser"></button>
</header>
@if (session('status'))
  <p class="flash" role="status">{{ session('status') }}
    @if (session('undo'))<form method="post" action="{{ session('undo') }}" class="flash-undo">@csrf <button class="link">Undo</button></form>@endif</p>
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
<script>
{
  // The header switch cycles Auto → Light → Dark.
  const b = document.getElementById('theme-toggle'), order = ['auto', 'light', 'dark'];
  const label = { auto: '◐ Auto', light: '☀ Light', dark: '☾ Dark' };
  const show = () => { b.textContent = label[Theme.get()]; b.setAttribute('aria-label', 'Theme: ' + Theme.get()); };
  b.onclick = () => { Theme.set(order[(order.indexOf(Theme.get()) + 1) % 3]); show(); };
  show();
}
</script>
<script src="{{ asset('js/lightbox.js') }}?v={{ filemtime(public_path('js/lightbox.js')) }}"></script>
<script src="{{ asset('js/forms.js') }}?v={{ filemtime(public_path('js/forms.js')) }}"></script>
@stack('scripts')
</body>
</html>
