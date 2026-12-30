<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'dark') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

        {{-- Installable app (PWA): standalone on the home screen, dark status bar. --}}
        <link rel="manifest" href="/manifest.webmanifest">
        {{-- A theme chosen in the app wins over the system one (null means dark, as for the class above). --}}
        @php($themeColor = ['dark' => '#0a0a0a', 'light' => '#ffffff'][$appearance ?? 'dark'] ?? null)
        <meta name="theme-color" content="{{ $themeColor ?? '#0a0a0a' }}" media="(prefers-color-scheme: dark)">
        <meta name="theme-color" content="{{ $themeColor ?? '#ffffff' }}" media="(prefers-color-scheme: light)">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Budget">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css.
             color-scheme also darkens native controls (selects, date pickers) before the app loads. --}}
        <style>
            html {
                background-color: oklch(1 0 0);
                color-scheme: light;
            }

            html.dark {
                background-color: oklch(0.145 0 0);
                color-scheme: dark;
            }
        </style>

        {{-- Browsers keep images for a year (nginx of the Docker image): when the drawing changes, raise v
             here, in errors/404.blade.php and in public/ (manifest.webmanifest, offline.html, sw.js).
             With sizes="any" on the .ico, Chrome ignores the .svg and its colours for dark tabs. --}}
        <link rel="icon" href="/favicon.ico?v=2" sizes="32x32">
        <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">

        {{-- The interface strings of the member's language, read synchronously by resources/js/lib/i18n.ts. --}}
        <script>
            window.__i18n = @json(['locale' => app()->getLocale(), 'messages' => \App\Support\Locales::messages(app()->getLocale())]);
        </script>

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
