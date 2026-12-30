{{--
    A plain page without the app's scripts or styles: an unknown address runs no
    web middleware, so there is no session, language or shared data to rely on.
    Same look as public/offline.html. It never says whether the thing exists for
    someone else.
--}}
@php
    $locale = \App\Support\Locales::forRequest(request());
    $theme = request()->cookie('appearance');
    $theme = in_array($theme, ['light', 'system'], true) ? $theme : 'dark';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" class="{{ $theme }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title>{{ __('Page not found', [], $locale) }} · Budget</title>
<link rel="icon" href="/favicon.ico?v=2" sizes="32x32">
<link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
<style>
  html { --bg: #0a0a0a; --text: #fafafa; --muted: #a3a3a3; color-scheme: dark; }
  html.light { --bg: #fff; --text: #0a0a0a; --muted: #737373; color-scheme: light; }
  @media (prefers-color-scheme: light) {
    html.system { --bg: #fff; --text: #0a0a0a; --muted: #737373; color-scheme: light; }
  }
  html, body { height: 100%; margin: 0; }
  body { display: flex; align-items: center; justify-content: center; background: var(--bg); color: var(--text);
         font: 16px/1.5 Inter, system-ui, -apple-system, sans-serif; text-align: center; padding: 24px; box-sizing: border-box; }
  main { max-width: 360px; }
  img { width: 72px; height: 72px; border-radius: 18px; }
  h1 { font-size: 20px; margin: 20px 0 4px; }
  p { color: var(--muted); margin: 0 0 24px; text-wrap: balance; }
  a { display: inline-block; background: var(--text); color: var(--bg); border-radius: 8px; padding: 10px 18px; font-weight: 600; text-decoration: none; }
  a:focus-visible { outline: 2px solid var(--muted); outline-offset: 3px; }
</style>
</head>
<body>
<main>
  <img src="/icons/icon-192.png?v=2" alt="">
  <h1>{{ __('Page not found', [], $locale) }}</h1>
  <p>{{ __('This page does not exist, or no longer does.', [], $locale) }}</p>
  <a href="/">{{ __('Back to home', [], $locale) }}</a>
  {{-- A change to something that is gone shows this page in a sealed frame over
       the app, where the link would be blocked: the frame is just closed. --}}
  <script>if (window.top !== window.self) document.querySelector('a').remove()</script>
</main>
</body>
</html>
