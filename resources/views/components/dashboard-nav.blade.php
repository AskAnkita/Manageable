@php
    /** The left panel of the dashboard. Each entry marks itself current by route name. */
    $links = [
        [
            'label' => 'Dashboard',
            'href' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
            'icon' => 'M3 12h7V3H3v9Zm11 9h7v-9h-7v9ZM3 21h7v-5H3v5Zm11-12h7V3h-7v6Z',
        ],
        [
            'label' => 'Bookings',
            'href' => route('bookings.index'),
            'active' => request()->routeIs('bookings.*'),
            'icon' => 'M8 3v3m8-3v3M3.5 9.5h17M5 5.5h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-11a2 2 0 0 1 2-2Z',
        ],
        [
            'label' => 'Events',
            'href' => route('event-types.index'),
            'active' => request()->routeIs('event-types.*'),
            'icon' => 'M12 7v5l3 2m7-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
        ],
        [
            'label' => 'Billing',
            'href' => route('billing.index'),
            'active' => request()->routeIs('billing.*'),
            'icon' => 'M3 10h18M5 6h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Zm11 9h3',
        ],
        [
            'label' => 'Settings',
            'href' => route('settings.edit'),
            'active' => request()->routeIs('settings.*'),
            'icon' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8.4-3a8.4 8.4 0 0 0-.13-1.46l2-1.56-2-3.46-2.37.95a8.4 8.4 0 0 0-2.53-1.47L15 2.5H9l-.37 2.5a8.4 8.4 0 0 0-2.53 1.47L3.73 5.52l-2 3.46 2 1.56a8.4 8.4 0 0 0 0 2.92l-2 1.56 2 3.46 2.37-.95a8.4 8.4 0 0 0 2.53 1.47L9 21.5h6l.37-2.5a8.4 8.4 0 0 0 2.53-1.47l2.37.95 2-3.46-2-1.56c.09-.48.13-.97.13-1.46Z',
        ],
        [
            'label' => 'Developers',
            'href' => route('api-credentials.index'),
            'active' => request()->routeIs('api-credentials.*'),
            'icon' => 'm8 16-4-4 4-4m8 0 4 4-4 4M14 4l-4 16',
        ],
    ];
@endphp

<nav
    {{ $attributes->class('shrink-0 lg:w-52 animate-fade-in') }}
    aria-label="Dashboard sections"
>
    <ul
        role="list"
        class="-mx-1 flex gap-1 overflow-x-auto px-1 pb-2 lg:sticky lg:top-8 lg:mx-0 lg:flex-col lg:overflow-visible lg:px-0 lg:pb-0"
    >
        @foreach ($links as $link)
            <li class="shrink-0 lg:shrink">
                <a
                    href="{{ $link['href'] }}"
                    @class([
                        'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors',
                        'bg-gray-900 text-white shadow-sm' => $link['active'],
                        'text-gray-600 hover:bg-gray-100/80 hover:text-gray-900' => ! $link['active'],
                    ])
                    @if ($link['active']) aria-current="page" @endif
                >
                    <svg
                        @class([
                            'size-4 shrink-0',
                            'text-white' => $link['active'],
                            'text-gray-400' => ! $link['active'],
                        ])
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                    >
                        <path d="{{ $link['icon'] }}"></path>
                    </svg>
                    {{ $link['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
