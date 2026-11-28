<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', config('app.name'))</title>
        <meta name="description" content="@yield('description')">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen overflow-x-hidden bg-white text-gray-900 antialiased">
        <x-background-wash />

        <header class="relative z-30 mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-6 animate-fade-in">
            <x-brand-mark animated />

            <x-marketing-nav />
        </header>

        <main>
            @yield('content')
        </main>

        <footer class="border-t border-gray-200/80 bg-white/60 backdrop-blur">
            <div class="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-4 px-6 py-8 text-sm text-gray-500 sm:flex-row">
                <p>&copy; {{ now()->year }} {{ config('app.name') }}</p>

                <nav class="flex items-center gap-5">
                    <a href="{{ route('pricing') }}" class="transition-colors hover:text-gray-900">Pricing</a>
                    <span>Built with Laravel</span>
                </nav>
            </div>
        </footer>

        <x-booking-modal />
    </body>
</html>
