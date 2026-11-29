<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-type="place">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="page-type" content="place">
        <meta name="site-kind" content="other">
        <meta name="page-kind" content="place">

        <style>
            html {
                background-color: oklch(0.985 0 0);
            }
        </style>

        @php($schoolFavicon = \App\Models\Setting::getAllCached()['school_favicon_path'] ?? null)
        @if ($schoolFavicon)
            <link rel="icon" href="{{ $schoolFavicon }}">
            <link rel="apple-touch-icon" href="{{ $schoolFavicon }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
            <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @endif

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
        <script type="module" src="/assets/moments/moments.js"></script>
    </body>
</html>
