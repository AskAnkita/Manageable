<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title') &middot; {{ config('app.name') }}</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-white text-gray-900 antialiased">
        <x-background-wash />

        <div class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-6 py-12">
            <x-brand-mark animated class="mb-8 self-center" />

            <div class="rounded-2xl border border-gray-200 bg-white/85 p-8 shadow-xl shadow-brand-900/5 backdrop-blur animate-fade-up">
                <h1 class="text-2xl font-semibold tracking-tight">@yield('heading')</h1>
                <p class="mt-1.5 text-sm text-gray-600">@yield('subheading')</p>

                @if ($errors->any())
                    <div class="mt-6 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                @yield('form')
            </div>

            <p class="mt-6 text-center text-sm text-gray-600 animate-fade-up [animation-delay:120ms]">
                @yield('footer')
            </p>
        </div>
    </body>
</html>
