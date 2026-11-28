@extends('marketing.layout')

@section('title', config('app.name').' — scheduling without the back-and-forth')

@section('description', config('app.name').' turns your calendar into a booking page. Share one link, let people pick a time that is genuinely free, and the invite lands in both calendars.')

@section('content')
    <section class="mx-auto grid w-full max-w-6xl items-center gap-16 px-6 pt-10 pb-24 lg:grid-cols-2 lg:gap-12 lg:pt-20">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-brand-50/80 px-3 py-1 text-xs font-medium text-brand-700 animate-fade-up">
                <span class="relative flex size-1.5">
                    <span class="absolute inline-flex size-full rounded-full bg-brand-500 animate-ping-slow"></span>
                    <span class="relative inline-flex size-1.5 rounded-full bg-brand-600"></span>
                </span>
                Live availability, straight from your calendar
            </span>

            <h1 class="mt-6 text-4xl font-semibold leading-[1.08] tracking-tight text-balance sm:text-5xl lg:text-6xl">
                <span class="block animate-fade-up [animation-delay:80ms]">Scheduling without</span>
                <span class="block animate-fade-up [animation-delay:180ms]">the back-and-forth.</span>
                <span class="mt-2 block bg-gradient-to-r from-brand-600 via-brand-500 to-sky-500 bg-clip-text text-transparent animate-fade-up [animation-delay:280ms]">
                    Managed by {{ config('app.name') }}.
                </span>
            </h1>

            <p class="mt-6 max-w-lg text-lg text-pretty text-gray-600 animate-fade-up [animation-delay:380ms]">
                Share one link. People see only the times you are genuinely free &mdash; in their own
                timezone &mdash; and the invite lands in both calendars before they close the tab.
            </p>

            <div class="mt-9 flex flex-wrap items-center gap-3 animate-fade-up [animation-delay:480ms]">
                <a
                    href="{{ $demoBookingUrl ?? '#how-it-works' }}"
                    @if ($demoBookingUrl) data-booking-modal-trigger @endif
                    class="group inline-flex items-center gap-2 rounded-md bg-gray-900 px-5 py-3 text-sm font-medium text-white shadow-sm transition-all hover:-translate-y-0.5 hover:bg-black hover:shadow-lg"
                >
                    Book a time
                    <svg class="size-4 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14M13 6l6 6-6 6"></path>
                    </svg>
                </a>

                <a
                    href="#how-it-works"
                    class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white/70 px-5 py-3 text-sm font-medium text-gray-700 backdrop-blur transition-colors hover:border-gray-900 hover:text-gray-900"
                >
                    How it works
                </a>
            </div>

            <dl class="mt-12 grid max-w-md grid-cols-3 gap-6 border-t border-gray-200 pt-8 animate-fade-up [animation-delay:580ms]">
                @foreach ([[\App\Services\BookingCreator::BOOKING_WINDOW_DAYS.' days', 'of open slots shown'], ['0', 'emails to agree a time'], ['Any', 'timezone, detected']] as [$value, $label])
                    <div>
                        <dt class="text-2xl font-semibold tracking-tight">{{ $value }}</dt>
                        <dd class="mt-1 text-xs leading-snug text-gray-500">{{ $label }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Floating preview of a real booking page. --}}
        <div class="relative animate-fade-up [animation-delay:320ms]">
            <div class="absolute inset-x-6 bottom-2 h-10 rounded-full bg-gray-900/10 blur-2xl"></div>

            <div class="relative animate-float">
                <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white/90 p-6 shadow-2xl shadow-brand-900/10 backdrop-blur">
                    {{-- Light sweeping across the card. --}}
                    <div class="pointer-events-none absolute inset-y-0 -left-1/3 w-1/3 bg-gradient-to-r from-transparent via-white/70 to-transparent animate-sweep" aria-hidden="true"></div>

                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">AG</span>
                        <div>
                            <p class="text-sm font-medium">Intro call</p>
                            <p class="text-xs text-gray-500">30 minutes &middot; Times in your timezone</p>
                        </div>
                    </div>

                    <p class="mt-6 text-xs font-semibold tracking-wide text-gray-500 uppercase">Thursday, 12 November</p>

                    <div class="mt-3 grid grid-cols-3 gap-2">
                        @foreach (['9:00 AM', '9:30 AM', '10:00 AM', '11:30 AM', '1:00 PM', '2:30 PM'] as $index => $time)
                            <span
                                @class([
                                    'rounded-md border px-2 py-2 text-center text-xs transition-colors animate-fade-up',
                                    'border-gray-900 bg-gray-900 text-white' => $index === 2,
                                    'border-gray-200 bg-white text-gray-700' => $index !== 2,
                                ])
                                style="animation-delay: {{ 520 + ($index * 70) }}ms"
                            >
                                {{ $time }}
                            </span>
                        @endforeach
                    </div>

                    <div class="mt-5 space-y-2 animate-fade-up [animation-delay:1000ms]">
                        <div class="h-9 rounded-md border border-gray-200 bg-gray-50"></div>
                        <div class="h-9 rounded-md border border-gray-200 bg-gray-50"></div>
                        <div class="flex h-9 items-center justify-center rounded-md bg-gray-900 text-xs font-medium text-white">
                            Confirm booking
                        </div>
                    </div>
                </div>

                {{-- Confirmation chip peeking out of the card. --}}
                <div class="absolute -bottom-5 -left-4 flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 shadow-lg animate-fade-up [animation-delay:1200ms] sm:-left-8">
                    <span class="flex size-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 13l4 4L19 7"></path>
                        </svg>
                    </span>
                    <span class="text-xs font-medium">Added to both calendars</span>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="mx-auto w-full max-w-6xl scroll-mt-16 px-6 py-20">
        <h2 class="text-sm font-semibold tracking-wide text-brand-700 uppercase">How it works</h2>
        <p class="mt-3 max-w-2xl text-3xl font-semibold tracking-tight text-balance">
            Three steps, and you never negotiate a time by email again.
        </p>

        <ol class="mt-12 grid gap-6 md:grid-cols-3">
            @foreach ([
                ['Connect your calendar', 'Manageable reads your real busy blocks, so a slot is only offered when it is actually open.'],
                ['Set your hours', 'Define the windows you are happy to meet in, plus buffers and how far ahead people can book.'],
                ['Share one link', 'Guests pick a time in their own timezone. The invite is written to both calendars instantly.'],
            ] as $index => [$title, $copy])
                <li
                    class="group relative rounded-xl border border-gray-200 bg-white/80 p-6 backdrop-blur transition-all duration-300 animate-fade-up hover:-translate-y-1 hover:border-gray-900 hover:shadow-xl"
                    style="animation-delay: {{ $index * 120 }}ms"
                >
                    <span class="flex size-9 items-center justify-center rounded-lg bg-gray-900 text-sm font-semibold text-white transition-transform duration-300 group-hover:scale-110">
                        {{ $index + 1 }}
                    </span>
                    <h3 class="mt-5 font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $copy }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section id="features" class="mx-auto w-full max-w-6xl scroll-mt-16 px-6 pb-24">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Timezone aware', 'Visitors see their own clock the moment the page opens — no mental arithmetic, no missed calls.'],
                ['No double bookings', 'Availability is recalculated per request and the slot is held the instant it is confirmed.'],
                ['Buffers that stick', 'Breathing room before and after a meeting is treated as busy, not as a suggestion.'],
                ['Cancel in one click', 'Every confirmation carries a private link to reschedule or cancel without asking you first.'],
            ] as $index => [$title, $copy])
                <div
                    class="rounded-xl border border-gray-200 bg-white/70 p-5 backdrop-blur transition-all duration-300 animate-fade-up hover:-translate-y-1 hover:border-brand-300 hover:bg-white"
                    style="animation-delay: {{ $index * 100 }}ms"
                >
                    <h3 class="text-sm font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $copy }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-12 flex flex-col items-center justify-between gap-4 rounded-2xl border border-gray-200 bg-white/70 px-6 py-6 backdrop-blur animate-fade-up sm:flex-row">
            <div>
                <h3 class="font-semibold">Free for one booking page, $6 a month for the rest.</h3>
                <p class="mt-1 text-sm text-gray-600">Every plan includes calendar sync, reminders and the cancel link.</p>
            </div>

            <a
                href="{{ route('pricing') }}"
                class="group inline-flex shrink-0 items-center gap-2 rounded-md bg-gray-900 px-5 py-3 text-sm font-medium text-white transition-all hover:-translate-y-0.5 hover:bg-black hover:shadow-lg"
            >
                See pricing
                <svg class="size-4 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14M13 6l6 6-6 6"></path>
                </svg>
            </a>
        </div>
    </section>
@endsection
