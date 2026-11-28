<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', config('app.name'))</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        /** The page is branded by whoever is being booked. */
        $brandUser = $user ?? $booking?->user ?? null;

        /** The branding editor previews the card alone, without the page chrome. */
        $showsChrome = ! request()->boolean('preview');

    @endphp

    <body
        class="flex min-h-screen flex-col overflow-x-hidden bg-canvas font-sans text-ink antialiased"
        style="{{ $brandUser?->booking_page_style }}"
    >
        {{-- Console-style top bar: white, hairline edge, full bleed over the grey canvas. --}}
        @if ($showsChrome)
            <header data-page-chrome class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur animate-fade-in">
                <div class="mx-auto flex h-14 w-full max-w-5xl items-center justify-between px-4 sm:px-6">
                    @if ($brandUser?->logo_url)
                        <img
                            src="{{ $brandUser->logo_url }}"
                            alt="{{ $brandUser->display_name }}"
                            class="max-h-9 max-w-44 object-contain object-left"
                        >
                    @else
                        <x-brand-mark animated />
                    @endif

                    @auth
                        <x-account-menu />
                    @endauth
                </div>
            </header>
        @endif

        <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-4 py-10 sm:px-6 sm:py-14">
            @yield('content')
        </main>

        @if ($showsChrome)
            <footer data-page-chrome class="pb-8 text-center text-xs text-ink-soft animate-fade-up [animation-delay:400ms]">
                Scheduling by <a href="{{ route('home') }}" class="font-medium text-ink transition-colors hover:text-brand-600">{{ config('app.name') }}</a>
            </footer>
        @endif
    </body>
</html>
