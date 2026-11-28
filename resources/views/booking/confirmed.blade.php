@extends('booking.layout')

@section('title', 'Booking confirmed')

@section('content')
    @php
        $localStart = $booking->start_at->setTimezone($booking->customer_timezone);
    @endphp

    <div class="relative mx-auto w-full max-w-xl animate-fade-up">
        <div class="relative overflow-hidden rounded-card border border-line bg-surface shadow-card-lg">
            <div class="h-1 bg-brand-500" aria-hidden="true"></div>

            <div class="p-6 sm:p-8">
                <span class="flex size-12 items-center justify-center rounded-control bg-brand-50 text-brand-600">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path class="animate-draw [stroke-dasharray:120]" d="M5 13l4 4L19 7"></path>
                    </svg>
                </span>

                <p class="mt-5 inline-flex items-center rounded-md bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700">Booking confirmed</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-balance">{{ $booking->eventType->name }}</h1>
                <p class="mt-1 text-ink-soft">with {{ $booking->user->name }}</p>

                <dl class="mt-7 divide-y divide-line overflow-hidden rounded-card border border-line bg-subtle text-sm">
                    <div class="flex items-start gap-3 p-4">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-control bg-surface text-brand-600 shadow-control">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v5l3 2"></path>
                            </svg>
                        </span>
                        <div>
                            <dt class="text-xs font-medium tracking-wide text-ink-soft uppercase">When</dt>
                            <dd class="mt-0.5 font-semibold text-ink">
                                {{ $localStart->format('l, j F Y') }} at {{ $localStart->format('g:i A') }}
                            </dd>
                            <dd class="mt-0.5 text-xs text-ink-soft">
                                {{ $booking->eventType->duration_minutes }} minutes &middot; {{ str_replace('_', ' ', $booking->customer_timezone) }}
                            </dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-4">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-control bg-surface text-brand-600 shadow-control">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 21a8 8 0 1 0-16 0"></path>
                                <circle cx="12" cy="8" r="4"></circle>
                            </svg>
                        </span>
                        <div>
                            <dt class="text-xs font-medium tracking-wide text-ink-soft uppercase">Booked for</dt>
                            <dd class="mt-0.5 font-semibold text-ink">{{ $booking->customer_name }}</dd>
                            <dd class="mt-0.5 text-xs text-ink-soft">{{ $booking->customer_email }}</dd>
                        </div>
                    </div>
                </dl>

                <p class="mt-6 text-sm text-ink-soft">
                    Keep this page handy &mdash; the link is private to this booking.
                </p>
            </div>
        </div>
    </div>
@endsection
