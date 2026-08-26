<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'myTube') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600|figtree:500,600|ibm-plex-mono:400&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <script>
            (function () {
                var theme = 'dark';
                try {
                    var storedTheme = localStorage.getItem('mytube.theme');
                    if (storedTheme === 'light' || storedTheme === 'high-contrast-dark' || storedTheme === 'high-contrast-light') {
                        theme = storedTheme;
                    } else if (storedTheme === 'system') {
                        theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                    } else if (storedTheme === 'dark') {
                        theme = 'dark';
                    }
                } catch (e) {}
                document.documentElement.dataset.theme = theme;
            })();
        </script>
    </head>
    <body class="min-h-full bg-abyss bg-aurora bg-fixed font-sans text-quartz antialiased">
        <div class="flex min-h-screen flex-col">
            <div class="absolute top-4 right-4 flex items-center gap-2 z-20">
                <x-theme-switcher />
                <x-language-switcher />
            </div>

            <div class="flex flex-1 flex-col items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
                <div class="flex w-full flex-col items-center sm:max-w-md">
                    <a href="{{ route('home') }}" class="mb-8 flex items-center gap-2.5">
                        <svg class="h-8 w-8 text-frosted-lilac" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <rect x="2.75" y="4.75" width="18.5" height="14.5" rx="2.25" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9.25 15 12l-5 2.75z" />
                        </svg>
                        <span class="font-display text-heading-sm font-medium tracking-[-0.02em]">{{ config('app.name', 'myTube') }}</span>
                    </a>

                    <div class="surface-card w-full p-6 shadow-card sm:p-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>

            <x-footer />

            <x-terms-modal />
            <x-cookies-modal />
            <x-license-modal />
            <x-cookies-banner />
        </div>
    </body>
</html>
