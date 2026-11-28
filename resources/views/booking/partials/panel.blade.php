{{--
    The booking card itself: a header with the host and event, then the month
    grid beside the times for the chosen day. Picking a time swaps that body for
    the confirmation form in place. Styled after a commerce admin console: grey
    canvas, white card, hairline borders and bevelled controls. Rendered both as
    a full page and as a fragment that the marketing pages drop into an overlay.

    Every accent reads from the `brand` ramp, so a host's own colour can be set
    by overriding `--color-brand-*` on this element.
--}}
@php
    $tintsDates = $tintsDates ?? $user->booking_theme['tint_dates'];

    $hostInitials = \Illuminate\Support\Str::of($user->name)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))
        ->implode('');
@endphp

<div
    data-booking-panel
    data-selected-date="{{ $selectedDate }}"
    class="relative {{ $panelClass ?? '' }}"
    style="{{ $user->booking_style }}"
>
    <div class="relative overflow-hidden rounded-card border border-line bg-surface shadow-card-lg">
        <div class="flex items-center gap-3 border-b border-line bg-subtle px-5 py-4 pr-14">
            @if ($user->logo_url)
                <img
                    data-brand-logo
                    src="{{ $user->logo_url }}"
                    alt="{{ $user->display_name }}"
                    class="h-9 max-w-28 shrink-0 object-contain object-left"
                >
            @else
                <span class="flex size-9 shrink-0 items-center justify-center rounded-control bg-brand-500 text-xs font-semibold text-white shadow-control-brand">
                    {{ $hostInitials }}
                </span>
            @endif

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold">{{ $eventType->name }}</p>
                <p class="truncate text-xs text-ink-soft">
                    with {{ $user->name }} &middot; {{ $eventType->duration_minutes }} minutes &middot; {{ str_replace('_', ' ', $customerTimezone) }}
                </p>
            </div>

            <p
                data-selected-summary
                @unless ($selectedStart) hidden @endunless
                class="rounded-control bg-brand-500 px-2.5 py-1.5 text-xs font-medium text-white shadow-control-brand"
            >
                <span data-summary-date>{{ $selectedStart?->setTimezone($customerTimezone)->format('l, j F') }}</span>
                <span class="text-white/50" aria-hidden="true">&middot;</span>
                <span data-summary-time>{{ $selectedStart?->setTimezone($customerTimezone)->format('g:i A') }}</span>
            </p>
        </div>

        <div data-step="pick" @if ($selectedStart) hidden @endif>
            <div class="grid lg:grid-cols-[minmax(0,1fr)_19rem]">
                <div class="p-5 sm:p-6">
                    <div class="mx-auto max-w-[22rem]">
                    @forelse ($calendarMonths as $month)
                        <div data-month="{{ $month['key'] }}" hidden>
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold">{{ $month['label'] }}</p>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        data-month-step="-1"
                                        aria-label="Previous month"
                                        class="flex size-8 items-center justify-center rounded-control bg-surface text-ink shadow-control transition-colors hover:bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:pointer-events-none disabled:bg-canvas disabled:text-ink-faint disabled:shadow-none"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M15 6l-6 6 6 6"></path>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        data-month-step="1"
                                        aria-label="Next month"
                                        class="flex size-8 items-center justify-center rounded-control bg-surface text-ink shadow-control transition-colors hover:bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:pointer-events-none disabled:bg-canvas disabled:text-ink-faint disabled:shadow-none"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M9 6l6 6-6 6"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="mt-4 grid grid-cols-7 text-center text-[0.625rem] font-semibold tracking-wide text-ink-faint uppercase">
                                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                                    <div class="pb-2">{{ $weekday }}</div>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-7 gap-1">
                                @foreach ($month['weeks'] as $week)
                                    @foreach ($week as $day)
                                        @if ($day['isAvailable'])
                                            <button
                                                type="button"
                                                data-date="{{ $day['date'] }}"
                                                aria-pressed="false"
                                                @class([
                                                    'group relative flex aspect-square items-center justify-center rounded-control text-sm font-medium transition-colors hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 aria-pressed:bg-brand-500 aria-pressed:text-white aria-pressed:shadow-control-brand',
                                                    'text-ink' => ! $tintsDates,
                                                    'bg-brand-50 text-brand-700' => $tintsDates,
                                                ])
                                            >
                                                {{ $day['day'] }}
                                                <span class="absolute bottom-1.5 size-1 rounded-full bg-dot group-aria-pressed:bg-white/80" aria-hidden="true"></span>
                                            </button>
                                        @else
                                            <span class="flex aspect-square items-center justify-center text-sm text-ink-faint">
                                                {{ $day['day'] }}
                                            </span>
                                        @endif
                                    @endforeach
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="flex flex-col items-center justify-center py-12 text-center">
                            <span class="flex size-10 items-center justify-center rounded-control bg-canvas text-ink-soft">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4.5" width="18" height="16" rx="3"></rect>
                                    <path d="M8 3v3M16 3v3M3 9.5h18"></path>
                                </svg>
                            </span>
                            <p class="mt-3 text-sm font-semibold">No open times right now</p>
                            <p class="mt-1 max-w-xs text-sm text-ink-soft">
                                There are no open times in the next {{ \App\Services\BookingCreator::BOOKING_WINDOW_DAYS }} days. Please check back later.
                            </p>
                        </div>
                    @endforelse
                    </div>
                </div>

                <div class="border-t border-line bg-subtle p-5 sm:p-6 lg:relative lg:border-t-0 lg:border-l">
                    @foreach ($slotsByDay as $date => $daySlots)
                        <div data-day="{{ $date }}" hidden class="lg:absolute lg:inset-0 lg:flex lg:flex-col lg:p-6">
                            <p class="text-sm font-semibold">
                                {{ \Carbon\CarbonImmutable::parse($date)->format('l, j F') }}
                            </p>
                            <p data-day-count class="mt-0.5 text-xs text-ink-soft">
                                {{ count($daySlots) }} {{ \Illuminate\Support\Str::plural('time', count($daySlots)) }} open
                            </p>

                            <div class="-mr-2 mt-3 max-h-[17.5rem] overflow-y-auto pr-2 lg:max-h-none lg:min-h-0 lg:flex-1">
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($daySlots as $slot)
                                        <a
                                            href="{{ route('booking.show', ['user' => $user, 'eventType' => $eventType->slug, 'tz' => $customerTimezone, 'start' => $slot->toIso8601String()]) }}"
                                            data-slot
                                            data-start="{{ $slot->toIso8601String() }}"
                                            data-day-label="{{ $slot->setTimezone($customerTimezone)->format('l, j F') }}"
                                            data-time-label="{{ $slot->setTimezone($customerTimezone)->format('g:i A') }}"
                                            class="rounded-control bg-surface px-2 py-2 text-center text-xs font-medium text-ink shadow-control transition-colors hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 animate-fade-up"
                                            style="animation-delay: {{ min($loop->index, 10) * 40 }}ms"
                                        >
                                            {{ $slot->setTimezone($customerTimezone)->format('g:i A') }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div data-step="confirm" @unless ($selectedStart) hidden @endunless class="px-5 py-6 sm:px-6">
            <form
                method="POST"
                action="{{ route('booking.store', ['user' => $user, 'eventType' => $eventType->slug]) }}"
                data-dialog-form
                class="mx-auto max-w-sm"
            >
                @csrf
                <input type="hidden" name="start" data-dialog-start value="{{ $selectedStart?->toIso8601String() }}">
                <input type="hidden" name="tz" value="{{ $customerTimezone }}">

                <p class="text-sm font-semibold">Confirm your booking</p>

                <p
                    data-dialog-error
                    hidden
                    class="mt-4 rounded-control border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                ></p>

                <div class="mt-4 space-y-3">
                    <div>
                        <label for="name" class="mb-1 block text-xs font-medium text-ink-soft">Your name</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            maxlength="255"
                            class="w-full rounded-control border border-line-strong bg-surface px-3 py-2 text-sm shadow-field transition-colors focus:border-brand-500 focus:ring-2 focus:ring-brand-500/25 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="email" class="mb-1 block text-xs font-medium text-ink-soft">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            maxlength="255"
                            class="w-full rounded-control border border-line-strong bg-surface px-3 py-2 text-sm shadow-field transition-colors focus:border-brand-500 focus:ring-2 focus:ring-brand-500/25 focus:outline-none"
                        >
                    </div>
                </div>

                <button
                    type="submit"
                    class="mt-5 flex h-10 w-full items-center justify-center rounded-control bg-brand-500 text-sm font-semibold text-white shadow-control-brand transition-colors hover:bg-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
                >
                    Confirm booking
                </button>

                <button
                    type="button"
                    data-step-back
                    class="mt-2 flex h-10 w-full items-center justify-center rounded-control bg-surface text-sm font-medium text-ink shadow-control transition-colors hover:bg-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
                >
                    Pick another time
                </button>
            </form>

            <div data-dialog-success hidden class="mx-auto max-w-sm text-center">
                <span class="mx-auto flex size-10 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 13l4 4L19 7"></path>
                    </svg>
                </span>

                <p class="mt-3 text-sm font-semibold">Added to both calendars</p>
                <p class="mt-1 text-xs text-ink-soft" data-success-when></p>
                <p class="mt-2 text-xs text-ink-soft">
                    A confirmation is on its way to <span class="font-medium text-ink" data-success-email></span>.
                </p>

                <div class="mt-5 flex gap-2">
                    <a
                        href="#"
                        data-success-url
                        class="flex h-10 flex-1 items-center justify-center rounded-control bg-surface text-sm font-medium text-ink shadow-control transition-colors hover:bg-subtle"
                    >
                        View details
                    </a>

                    <button
                        type="button"
                        data-booking-done
                        class="flex h-10 flex-1 items-center justify-center rounded-control bg-brand-500 text-sm font-semibold text-white shadow-control-brand transition-colors hover:bg-brand-600"
                    >
                        Done
                    </button>
                </div>
            </div>
        </div>

        @if ($user->booking_theme['note'])
        <p data-booking-note data-pick-only @if ($selectedStart) hidden @endif class="flex items-center gap-2 border-t border-line bg-subtle px-5 py-3 text-xs text-ink-soft sm:px-6">
            <span class="relative flex size-1.5 shrink-0">
                <span class="absolute inline-flex size-full rounded-full bg-dot animate-ping-slow"></span>
                <span class="relative inline-flex size-1.5 rounded-full bg-dot"></span>
            </span>
            <span class="min-w-0">
                <span class="font-semibold text-ink">Live availability</span>
                &mdash; every time shown is genuinely free in your timezone. Instant confirmation.
            </span>
        </p>
        @endif
    </div>
</div>
