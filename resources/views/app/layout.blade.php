<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title') &middot; {{ config('app.name') }}</title>
        <meta name="robots" content="noindex">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen overflow-x-hidden bg-white text-gray-900 antialiased">
        <x-background-wash />

        <div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col px-4 py-6 sm:px-6 sm:py-8">
            <header class="relative z-30 flex items-center justify-between gap-4 animate-fade-in">
                <x-brand-mark animated class="shrink-0" />

                <div class="flex items-center gap-4 text-sm font-medium text-gray-600">
                    @auth
                        @php($ownerFirstEventType = auth()->user()->eventTypes()->oldest('id')->first())

                        @if ($ownerFirstEventType)
                            <a
                                href="{{ route('booking.show', ['user' => auth()->user(), 'eventType' => $ownerFirstEventType->slug]) }}"
                                class="hidden items-center gap-1.5 rounded-full border border-gray-300 bg-white/70 px-3.5 py-1.5 backdrop-blur transition-colors hover:border-gray-900 hover:text-gray-900 sm:inline-flex"
                            >
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.8 1.8"></path>
                                    <path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.8-1.8"></path>
                                </svg>
                                View booking page
                            </a>
                        @endif

                        <x-account-menu />
                    @endauth
                </div>
            </header>

            <div class="flex flex-1 flex-col gap-8 pt-8 lg:flex-row lg:gap-10">
                @unless ($hidesNav ?? false)
                    <x-dashboard-nav />
                @endunless

                <main class="min-w-0 flex-1 pb-10">
                    @if (session('status'))
                        <div
                            class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-800 backdrop-blur animate-fade-up"
                            role="status"
                        >
                            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 6 9 17l-5-5"></path>
                            </svg>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>

            <footer class="border-t border-gray-200/80 pt-6 text-xs text-gray-500">
                &copy; {{ now()->year }} {{ config('app.name') }}
            </footer>
        </div>
    </body>
</html>
