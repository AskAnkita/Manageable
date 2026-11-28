@extends('marketing.layout')

@section('title', 'Pricing · '.config('app.name'))

@section('description', config('app.name').' is free for one booking page and $6 a month for unlimited event types. Calendar sync, Google Meet links, confirmations and reminders are included on every plan.')

@section('content')
    @php
        $monthlyPrice = 6;
        $yearlyPrice = 60;

        /** @var array<int, array{name: string, price: string, cadence: ?string, note: string, summary: string, cta: string, featured: bool, includes: string, features: array<int, string>}> $plans */
        $plans = [
            [
                'name' => 'Free',
                'price' => '$0',
                'cadence' => 'forever',
                'note' => 'No card, no trial clock.',
                'summary' => 'One booking page, running properly. Enough for a single kind of meeting.',
                'cta' => 'Start free',
                'featured' => false,
                'includes' => 'What you get',
                'features' => [
                    '1 event type (one meeting length, one link)',
                    'Unlimited bookings every month',
                    'Google Calendar sync — busy times are never offered',
                    'Google Meet link created with each booking',
                    'Confirmation email with a calendar invite attached',
                    'One reminder before the meeting starts',
                    'Guest timezone detected automatically',
                    '"Powered by '.config('app.name').'" shown on your page',
                ],
            ],
            [
                'name' => 'Starter',
                'price' => '$'.$monthlyPrice,
                'cadence' => 'per month',
                'note' => 'Or $'.$yearlyPrice.' a year — two months free.',
                'summary' => 'For anyone whose week holds more than one kind of meeting.',
                'cta' => 'Get Starter',
                'featured' => true,
                'includes' => 'Everything in Free, plus',
                'features' => [
                    'Unlimited event types — intro call, review, workshop',
                    'Per-event buffers before and after',
                    'Minimum notice and how far ahead people may book',
                    'Your branding only — the '.config('app.name').' badge comes off',
                    'Priority email support, answered the same working day',
                    'Cancel or switch plans whenever you like',
                ],
            ],
        ];

        /** @var array<int, array{feature: string, free: string, starter: string}> $comparison */
        $comparison = [
            ['feature' => 'Event types', 'free' => '1', 'starter' => 'Unlimited'],
            ['feature' => 'Bookings per month', 'free' => 'Unlimited', 'starter' => 'Unlimited'],
            ['feature' => 'Public booking page', 'free' => 'yes', 'starter' => 'yes'],
            ['feature' => 'Google Calendar sync', 'free' => 'yes', 'starter' => 'yes'],
            ['feature' => 'Google Meet link per booking', 'free' => 'yes', 'starter' => 'yes'],
            ['feature' => 'Confirmation email with .ics invite', 'free' => 'yes', 'starter' => 'yes'],
            ['feature' => 'Reminder before the meeting', 'free' => 'yes', 'starter' => 'yes'],
            ['feature' => 'Guest timezone detection', 'free' => 'yes', 'starter' => 'yes'],
            ['feature' => 'Cancel link for guests', 'free' => 'yes', 'starter' => 'yes'],
            ['feature' => 'Buffers, minimum notice, booking window', 'free' => 'no', 'starter' => 'yes'],
            ['feature' => config('app.name').' badge on your page', 'free' => 'Shown', 'starter' => 'Removed'],
            ['feature' => 'Support', 'free' => 'Email', 'starter' => 'Priority email'],
        ];

        /** @var array<int, array{question: string, answer: string}> $questions */
        $questions = [
            [
                'question' => 'Can I start free and upgrade later?',
                'answer' => 'Yes. Your link, your past bookings and your hours all stay exactly as they are — upgrading only lifts the one-event-type limit and takes the badge off your page.',
            ],
            [
                'question' => 'What happens to my second event type if I downgrade?',
                'answer' => 'Nothing is deleted. Event types beyond the first are paused, so their links stop taking new bookings until you pick which one the free plan should keep.',
            ],
            [
                'question' => 'Do I need a Google account?',
                'answer' => 'For calendar sync and Meet links, yes — Google Calendar is the calendar '.config('app.name').' connects to today. You can still run a booking page without connecting one; it just works from your hours alone.',
            ],
            [
                'question' => 'Can you take payment from my guests?',
                'answer' => 'Not yet. '.config('app.name').' books the time, sends the invite and keeps your calendar straight. Collecting money from your clients is not part of it.',
            ],
            [
                'question' => 'How do I cancel?',
                'answer' => 'From your account, in one click, with no email to anyone. Starter keeps working until the end of the period you have already paid for, then drops to Free.',
            ],
        ];
    @endphp

    <section class="mx-auto w-full max-w-6xl px-6 pt-10 pb-16 text-center lg:pt-16">
        <span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-brand-50/80 px-3 py-1 text-xs font-medium text-brand-700 animate-fade-up">
            <span class="relative flex size-1.5">
                <span class="absolute inline-flex size-full rounded-full bg-brand-500 animate-ping-slow"></span>
                <span class="relative inline-flex size-1.5 rounded-full bg-brand-600"></span>
            </span>
            Two plans, no sales call
        </span>

        <h1 class="mx-auto mt-6 max-w-3xl text-4xl font-semibold leading-[1.1] tracking-tight text-balance animate-fade-up [animation-delay:80ms] sm:text-5xl">
            Pay for the scheduling,
            <span class="bg-gradient-to-r from-brand-600 via-brand-500 to-sky-500 bg-clip-text text-transparent">not the seat count.</span>
        </h1>

        <p class="mx-auto mt-6 max-w-xl text-lg text-pretty text-gray-600 animate-fade-up [animation-delay:180ms]">
            Calendar sync, Meet links, confirmations, reminders and the cancel link are in both
            plans. The paid one simply lets you run more than one kind of meeting.
        </p>
    </section>

    {{-- The two plans, side by side. --}}
    <section class="mx-auto w-full max-w-4xl px-6 pb-20">
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($plans as $index => $plan)
                <div
                    @class([
                        'relative flex flex-col rounded-2xl border p-7 backdrop-blur transition-all duration-300 animate-fade-up hover:-translate-y-1',
                        'border-gray-900 bg-white shadow-2xl shadow-brand-900/10' => $plan['featured'],
                        'border-gray-200 bg-white/70 hover:border-gray-900 hover:shadow-xl' => ! $plan['featured'],
                    ])
                    style="animation-delay: {{ $index * 120 }}ms"
                >
                    @if ($plan['featured'])
                        <span class="absolute -top-3 right-7 rounded-full bg-gray-900 px-3 py-1 text-xs font-medium text-white shadow-sm">
                            Most popular
                        </span>
                    @endif

                    <h2 class="text-sm font-semibold tracking-wide text-brand-700 uppercase">{{ $plan['name'] }}</h2>

                    <p class="mt-4 flex items-baseline gap-2">
                        <span class="text-4xl font-semibold tracking-tight">{{ $plan['price'] }}</span>
                        <span class="text-sm text-gray-500">{{ $plan['cadence'] }}</span>
                    </p>

                    <p class="mt-1.5 text-xs text-gray-500">{{ $plan['note'] }}</p>

                    <p class="mt-5 text-sm leading-relaxed text-pretty text-gray-600">{{ $plan['summary'] }}</p>

                    <a
                        href="{{ route('register') }}"
                        @class([
                            'group mt-6 inline-flex items-center justify-center gap-2 rounded-md px-5 py-3 text-sm font-medium transition-all hover:-translate-y-0.5',
                            'bg-gray-900 text-white hover:bg-black hover:shadow-lg' => $plan['featured'],
                            'border border-gray-300 bg-white/70 text-gray-700 hover:border-gray-900 hover:text-gray-900' => ! $plan['featured'],
                        ])
                    >
                        {{ $plan['cta'] }}
                        <svg class="size-4 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6"></path>
                        </svg>
                    </a>

                    <p class="mt-7 text-xs font-semibold tracking-wide text-gray-500 uppercase">{{ $plan['includes'] }}</p>

                    <ul class="mt-4 flex flex-1 flex-col gap-3 text-sm text-gray-700">
                        @foreach ($plan['features'] as $feature)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </span>
                                <span class="leading-relaxed">{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Line-by-line comparison. --}}
    <section class="mx-auto w-full max-w-4xl px-6 pb-20">
        <h2 class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Side by side</h2>
        <p class="mt-3 text-3xl font-semibold tracking-tight text-balance">Exactly what differs.</p>
        <p class="mt-3 max-w-xl text-pretty text-gray-600">
            Both plans do the whole scheduling job &mdash; calendar sync, Meet links, confirmations,
            reminders and the cancel link. Starter lifts the limits.
        </p>

        <div class="mt-10 overflow-hidden rounded-2xl border border-gray-200 bg-white/70 backdrop-blur animate-fade-up">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Feature comparison of the Free and Starter plans</caption>

                <thead>
                    <tr class="border-b border-gray-200 bg-white/60">
                        <th scope="col" class="px-5 py-4 font-semibold">Feature</th>
                        <th scope="col" class="px-3 py-4 text-center font-semibold sm:px-5">Free</th>
                        <th scope="col" class="px-3 py-4 text-center font-semibold sm:px-5">Starter</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200/80">
                    @foreach ($comparison as $row)
                        <tr class="transition-colors hover:bg-brand-50/40">
                            <th scope="row" class="px-5 py-3.5 font-normal text-gray-700">{{ $row['feature'] }}</th>

                            @foreach ([$row['free'], $row['starter']] as $value)
                                <td class="px-3 py-3.5 text-center text-gray-700 sm:px-5">
                                    @if ($value === 'yes')
                                        <span class="mx-auto flex size-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M5 13l4 4L19 7"></path>
                                            </svg>
                                            <span class="sr-only">Included</span>
                                        </span>
                                    @elseif ($value === 'no')
                                        <span class="mx-auto flex size-5 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                                            <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M6 12h12"></path>
                                            </svg>
                                            <span class="sr-only">Not included</span>
                                        </span>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Questions people actually ask before paying. --}}
    <section class="mx-auto w-full max-w-3xl px-6 pb-20">
        <h2 class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Before you pay</h2>
        <p class="mt-3 text-3xl font-semibold tracking-tight text-balance">Fair questions.</p>

        <div class="mt-10 divide-y divide-gray-200/80 overflow-hidden rounded-2xl border border-gray-200 bg-white/70 backdrop-blur animate-fade-up">
            @foreach ($questions as $question)
                <details class="group">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-medium transition-colors hover:bg-brand-50/40 [&::-webkit-details-marker]:hidden">
                        {{ $question['question'] }}
                        <svg class="size-4 shrink-0 text-gray-400 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"></path>
                        </svg>
                    </summary>

                    <p class="px-5 pb-5 text-sm leading-relaxed text-gray-600">{{ $question['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </section>

    <section class="mx-auto w-full max-w-4xl px-6 pb-24">
        <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white/80 p-8 text-center shadow-2xl shadow-brand-900/10 backdrop-blur animate-fade-up sm:p-12">
            <div class="pointer-events-none absolute inset-y-0 -left-1/3 w-1/3 bg-gradient-to-r from-transparent via-white/70 to-transparent animate-sweep" aria-hidden="true"></div>

            <h2 class="text-3xl font-semibold tracking-tight text-balance">Set your hours once. Share one link.</h2>
            <p class="mx-auto mt-4 max-w-lg text-pretty text-gray-600">
                Free covers a single booking page for as long as you want it. Starter is
                ${{ $monthlyPrice }} a month when one page stops being enough.
            </p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a
                    href="{{ route('register') }}"
                    class="group inline-flex items-center gap-2 rounded-md bg-gray-900 px-5 py-3 text-sm font-medium text-white transition-all hover:-translate-y-0.5 hover:bg-black hover:shadow-lg"
                >
                    Create your booking page
                    <svg class="size-4 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6"></path>
                    </svg>
                </a>

                <a
                    href="{{ route('home') }}#how-it-works"
                    class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white/70 px-5 py-3 text-sm font-medium text-gray-700 backdrop-blur transition-colors hover:border-gray-900 hover:text-gray-900"
                >
                    How it works
                </a>
            </div>
        </div>
    </section>
@endsection
