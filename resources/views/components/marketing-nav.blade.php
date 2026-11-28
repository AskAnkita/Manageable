@php
    /** Anchor links only scroll on the landing page itself; elsewhere they need the full path. */
    $isHome = request()->routeIs('home');
    $anchor = fn (string $fragment): string => $isHome ? $fragment : route('home').$fragment;
@endphp

<nav {{ $attributes->class('flex items-center gap-5 text-sm font-medium text-gray-600') }}>
    <a href="{{ $anchor('#how-it-works') }}" class="hidden transition-colors hover:text-gray-900 sm:block">How it works</a>
    <a href="{{ $anchor('#features') }}" class="hidden transition-colors hover:text-gray-900 sm:block">Features</a>

    <a
        href="{{ route('pricing') }}"
        @class([
            'transition-colors hover:text-gray-900',
            'text-gray-900' => request()->routeIs('pricing'),
        ])
    >
        Pricing
    </a>

    @auth
        <x-account-menu />
    @else
        <a href="{{ route('login') }}" class="transition-colors hover:text-gray-900">Log in</a>
        <a href="{{ route('register') }}" class="rounded-md bg-gray-900 px-3.5 py-2 text-white transition-colors hover:bg-black">
            Sign up free
        </a>
    @endauth
</nav>
