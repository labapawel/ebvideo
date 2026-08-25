{{-- Minimalny layout dla /embed/{uuid} (Faza 7): wyłącznie odtwarzacz, bez chrome'u. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">

        <title>{{ $title ?? config('app.name', 'myTube') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="h-full bg-ink font-sans text-quartz antialiased">
        <div class="flex h-full w-full items-center justify-center">
            {{ $slot }}
        </div>

        @stack('scripts')
    </body>
</html>
