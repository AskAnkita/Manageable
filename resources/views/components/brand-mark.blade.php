@props(['animated' => false, 'href' => null])

<a href="{{ $href ?? route('home') }}" {{ $attributes->class('flex items-center gap-2.5') }}>
    <span class="flex size-9 items-center justify-center rounded-xl bg-gray-900 text-white shadow-sm">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4.5" width="18" height="16" rx="3"></rect>
            <path d="M8 3v3M16 3v3M3 9.5h18"></path>
            <path d="M8.5 14.5l2.5 2.5 4.5-4.5" @class(['animate-draw [stroke-dasharray:120]' => $animated])></path>
        </svg>
    </span>
    <span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
</a>
