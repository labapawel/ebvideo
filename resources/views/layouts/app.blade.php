<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'myTube') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600|figtree:500,600|ibm-plex-mono:400&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- Alpine startuje dopiero na koncu <body>, wiec bez tego motyw, sidebar i panel opisow
             zdazylyby mrugnac przed wlasciwym stanem. Ustawiamy stan na <html> jeszcze przed
             pierwszym malowaniem - skrypt musi byc inline i blokujacy. --}}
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

                var open = true;
                try { open = localStorage.getItem('mytube.sidebar') !== 'closed'; } catch (e) {}
                document.documentElement.dataset.sidebar = open ? 'open' : 'closed';

                var notesOn = false;
                try { notesOn = localStorage.getItem('mytube.notes') === 'on'; } catch (e) {}
                document.documentElement.dataset.notes = notesOn ? 'on' : 'off';
            })();
        </script>

        @stack('head')
    </head>

    {{-- Poswiata aurory towarzyszy calej aplikacji, wiec w wariancie przygaszonym
         (`aurora-soft`) - pelna sila jest zarezerwowana dla sekcji hero. --}}
    <body class="min-h-full bg-abyss bg-aurora-soft bg-fixed font-sans text-quartz antialiased">
        <div
            class="flex min-h-screen flex-col"
            x-data="{
                sidebarOpen: false,
                desktop() { return window.matchMedia('(min-width: 1024px)').matches },
                stored() {
                    try { return localStorage.getItem('mytube.sidebar') !== 'closed' } catch (e) { return true }
                },
                init() {
                    this.sidebarOpen = this.desktop() ? this.stored() : false;
                    this.sync();

                    // Reagujemy tylko na przekroczenie progu lg, nie na kazdy resize
                    // (na mobile pasek adresu chowa sie i zamykalby menu w kolko).
                    window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => {
                        this.sidebarOpen = e.matches ? this.stored() : false;
                        this.sync();
                    });
                },

                // data-sidebar na <html> to zrodlo prawdy dla szerokosci panelu na desktopie
                // (ustawiane juz przez skrypt w <head>) - tu tylko utrzymujemy je w zgodzie ze stanem.
                sync() {
                    document.documentElement.dataset.sidebar = this.sidebarOpen ? 'open' : 'closed';
                },

                toggleSidebar() {
                    this.sidebarOpen = ! this.sidebarOpen;
                    this.sync();

                    // Wybor zapamietujemy wylacznie dla desktopu - na mobile menu ma
                    // zawsze startowac zamkniete.
                    if (this.desktop()) {
                        try { localStorage.setItem('mytube.sidebar', this.sidebarOpen ? 'open' : 'closed') } catch (e) {}
                    }
                },
                closeOnMobile() {
                    if (! this.desktop()) { this.sidebarOpen = false; this.sync() }
                },
            }"
            @keydown.escape.window="closeOnMobile()"
        >
            @include('layouts.partials.topbar')

            {{-- Przyciemnienie tła przy otwartym sidebarze na mobile. --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                @click="sidebarOpen = false; sync()"
                class="fixed inset-0 z-30 bg-ink/70 backdrop-blur-sm lg:hidden"
                aria-hidden="true"
            ></div>

            <div class="flex w-full flex-1">
                @include('layouts.partials.sidebar')

                <main class="min-w-0 flex-1 px-5 py-8 sm:px-8 lg:px-10">
                    @isset($header)
                        <header class="mb-8">
                            {{ $header }}
                        </header>
                    @endisset

                    {{ $slot }}
                </main>
            </div>

            <x-footer />

            <x-terms-modal />
            <x-cookies-modal />
            <x-license-modal />
            <x-cookies-banner />
        </div>

        @stack('scripts')
    </body>
</html>
