<!DOCTYPE html>
@php($plantTheme = $attributes->has('plant-theme'))
@php($plantEditorial = $plantTheme && $attributes->has('plant-editorial'))
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        @if ($plantTheme)
            <script>
                try {
                    if (localStorage.getItem('mizuyari.theme') === 'dark') {
                        document.documentElement.dataset.plantTheme = 'dark';
                    }
                } catch {}
            </script>
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div @class(['min-h-screen', 'plant-app' => $plantTheme, 'plant-app--editorial' => $plantEditorial, 'bg-gray-100' => ! $plantTheme])
            @if ($plantTheme) x-data="plantTheme" @endif>
            @include($plantEditorial ? 'layouts.plant-navigation' : 'layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
