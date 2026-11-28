@extends('app.layout')

@section('title', 'Bookings')

@section('content')
    @php
        $tabs = [
            'upcoming' => 'Upcoming',
            'past' => 'Past',
            'cancelled' => 'Cancelled',
        ];

        $emptyMessages = [
            'upcoming' => 'No upcoming bookings. Share your booking link and they will appear here.',
            'past' => 'No past bookings yet.',
            'cancelled' => 'No cancelled bookings.',
        ];
    @endphp

    <div class="animate-fade-up">
        <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Bookings</h1>
        <p class="mt-1.5 text-sm text-gray-600">
            Everything booked on your page, in your own time zone
            ({{ str_replace('_', ' ', $timezone) }}).
        </p>
    </div>

    @if ($filter === 'upcoming' && $nextBooking)
        @php
            $nextStart = $nextBooking->start_at->setTimezone($timezone);
        @endphp

        <div class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white/85 shadow-xl shadow-brand-900/5 backdrop-blur animate-fade-up [animation-delay:80ms]">
            <div class="h-1 bg-gradient-to-r from-brand-600 via-brand-500 to-sky-400" aria-hidden="true"></div>

            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="min-w-0">
                    <p class="text-xs font-medium tracking-wide text-brand-700 uppercase">Next up</p>
                    <p class="mt-1.5 text-lg font-semibold tracking-tight">
                        {{ $nextBooking->eventType->name }} with {{ $nextBooking->customer_name }}
                    </p>
                    <p class="mt-0.5 text-sm text-gray-600">
                        {{ $nextStart->format('l, j F') }} at {{ $nextStart->format('g:i A') }}
                        &middot; {{ $nextStart->diffForHumans() }}
                    </p>
                </div>

                @if ($nextBooking->meet_link)
                    <a
                        href="{{ $nextBooking->meet_link }}"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black"
                    >
                        Join meeting
                    </a>
                @endif
            </div>
        </div>
    @endif

    <nav class="mt-8 flex flex-wrap items-center gap-2 animate-fade-up [animation-delay:120ms]" aria-label="Filter bookings">
        @foreach ($tabs as $value => $label)
            <a
                href="{{ route('bookings.index', $value === 'upcoming' ? [] : ['filter' => $value]) }}"
                @class([
                    'inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors',
                    'border-gray-900 bg-gray-900 text-white' => $filter === $value,
                    'border-gray-300 bg-white/70 text-gray-700 backdrop-blur hover:border-gray-900 hover:text-gray-900' => $filter !== $value,
                ])
                @if ($filter === $value) aria-current="page" @endif
            >
                {{ $label }}
                <span @class([
                    'rounded-full px-1.5 py-0.5 text-xs',
                    'bg-white/20' => $filter === $value,
                    'bg-gray-100 text-gray-600' => $filter !== $value,
                ])>
                    {{ $counts[$value] }}
                </span>
            </a>
        @endforeach
    </nav>

    <div class="mt-5 animate-fade-up [animation-delay:160ms]">
        @if ($bookings->isEmpty())
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white/60 p-10 text-center backdrop-blur">
                <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4.5" width="18" height="16" rx="3"></rect>
                        <path d="M8 3v3M16 3v3M3 9.5h18"></path>
                    </svg>
                </span>
                <p class="mt-4 text-sm text-gray-600">{{ $emptyMessages[$filter] }}</p>
            </div>
        @else
            <ul role="list" class="divide-y divide-gray-200/80 overflow-hidden rounded-2xl border border-gray-200 bg-white/80 shadow-sm backdrop-blur">
                @foreach ($bookings as $booking)
                    @php
                        $localStart = $booking->start_at->setTimezone($timezone);
                        $localEnd = $booking->end_at->setTimezone($timezone);
                        $isCancelled = $booking->status === 'cancelled';
                    @endphp

                    <li class="flex flex-col gap-4 p-4 transition-colors hover:bg-white sm:flex-row sm:items-center sm:gap-5 sm:p-5">
                        <div @class([
                            'flex size-14 shrink-0 flex-col items-center justify-center rounded-xl border',
                            'border-gray-200 bg-gray-50 text-gray-400' => $isCancelled,
                            'border-brand-100 bg-brand-50 text-brand-700' => ! $isCancelled,
                        ])>
                            <span class="text-[0.65rem] font-semibold tracking-wide uppercase">{{ $localStart->format('M') }}</span>
                            <span class="text-xl leading-none font-semibold">{{ $localStart->format('j') }}</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p @class([
                                'truncate font-medium',
                                'text-gray-500 line-through' => $isCancelled,
                            ])>
                                {{ $booking->eventType->name }}
                            </p>
                            <p class="mt-0.5 text-sm text-gray-600">
                                {{ $localStart->format('D, j M') }} &middot;
                                {{ $localStart->format('g:i A') }} &ndash; {{ $localEnd->format('g:i A') }}
                                <span class="text-gray-400">({{ $booking->eventType->duration_minutes }} min)</span>
                            </p>
                            <p class="mt-1 truncate text-sm text-gray-500">
                                {{ $booking->customer_name }} &middot;
                                <a href="mailto:{{ $booking->customer_email }}" class="transition-colors hover:text-gray-900 hover:underline">
                                    {{ $booking->customer_email }}
                                </a>
                            </p>
                            @if ($booking->customer_timezone !== $timezone)
                                <p class="mt-1 text-xs text-gray-400">
                                    Guest time zone: {{ str_replace('_', ' ', $booking->customer_timezone) }}
                                    ({{ $booking->start_at->setTimezone($booking->customer_timezone)->format('g:i A') }} their time)
                                </p>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 sm:flex-col sm:items-end sm:gap-2">
                            <span @class([
                                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                'bg-gray-100 text-gray-500' => $isCancelled,
                                'bg-emerald-100 text-emerald-700' => ! $isCancelled,
                            ])>
                                <span @class([
                                    'size-1.5 rounded-full',
                                    'bg-gray-400' => $isCancelled,
                                    'bg-emerald-600' => ! $isCancelled,
                                ])></span>
                                {{ ucfirst($booking->status) }}
                            </span>

                            @if ($booking->meet_link && ! $isCancelled)
                                <a href="{{ $booking->meet_link }}" class="text-xs font-medium text-brand-600 transition-colors hover:text-brand-700 hover:underline">
                                    Meet link
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($bookings->hasPages())
                <div class="mt-6">
                    {{ $bookings->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
