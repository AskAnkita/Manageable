@extends('app.layout')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = auth()->user();
        $outstanding = collect($setupSteps)->reject(fn (array $step): bool => $step['done']);
        $busiest = $weekdayLoad->max() ?: 1;

        $tiles = [
            ['label' => 'Upcoming', 'value' => $stats['upcoming'], 'note' => 'confirmed, still ahead'],
            ['label' => 'This week', 'value' => $stats['thisWeek'], 'note' => 'bookings in your week'],
            ['label' => 'This month', 'value' => $stats['thisMonth'], 'note' => 'confirmed this month'],
            ['label' => 'Hours booked', 'value' => $stats['hoursBooked'], 'note' => 'meeting time this month'],
        ];
    @endphp

    <div class="animate-fade-up">
        <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
            {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }}, here is your week
        </h1>
        <p class="mt-1.5 text-sm text-gray-600">
            {{ $user->display_name }} &middot; all times in {{ str_replace('_', ' ', $timezone) }}.
        </p>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 animate-fade-up [animation-delay:60ms] lg:grid-cols-4">
        @foreach ($tiles as $tile)
            <div class="rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm backdrop-blur">
                <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">{{ $tile['label'] }}</p>
                <p class="mt-2 text-3xl leading-none font-semibold tracking-tight">{{ $tile['value'] }}</p>
                <p class="mt-2 text-xs text-gray-500">{{ $tile['note'] }}</p>
            </div>
        @endforeach
    </div>

    @if ($outstanding->isNotEmpty())
        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50/70 p-5 backdrop-blur animate-fade-up [animation-delay:100ms]">
            <p class="text-sm font-semibold text-amber-900">
                {{ $outstanding->count() }} thing{{ $outstanding->count() === 1 ? '' : 's' }} left before your page is fully set up
            </p>

            <ul role="list" class="mt-3 space-y-2">
                @foreach ($setupSteps as $step)
                    <li class="flex items-center gap-3 text-sm">
                        <span @class([
                            'flex size-5 shrink-0 items-center justify-center rounded-full border text-[0.6rem]',
                            'border-emerald-300 bg-emerald-100 text-emerald-700' => $step['done'],
                            'border-amber-300 bg-white text-amber-600' => ! $step['done'],
                        ])>
                            @if ($step['done'])
                                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                            @endif
                        </span>

                        <span @class(['flex-1', 'text-gray-500 line-through' => $step['done'], 'text-amber-900' => ! $step['done']])>
                            {{ $step['label'] }}
                        </span>

                        @if (! $step['done'])
                            @if ($step['href'])
                                <a href="{{ $step['href'] }}" class="shrink-0 text-xs font-medium text-amber-800 underline-offset-2 hover:underline">
                                    {{ $step['cta'] }}
                                </a>
                            @else
                                <span class="shrink-0 text-xs text-amber-700/70">{{ $step['cta'] }}</span>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($nextBooking)
        @php($nextStart = $nextBooking->start_at->setTimezone($timezone))

        <div class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white/85 shadow-xl shadow-brand-900/5 backdrop-blur animate-fade-up [animation-delay:140ms]">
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
                    <a href="{{ $nextBooking->meet_link }}" class="inline-flex shrink-0 items-center justify-center rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black">
                        Join meeting
                    </a>
                @endif
            </div>
        </div>
    @endif

    <div class="mt-6 grid gap-5 animate-fade-up [animation-delay:160ms] lg:grid-cols-5">
        <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur lg:col-span-3">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-sm font-semibold">Next five bookings</h2>
                <a href="{{ route('bookings.index') }}" class="text-xs font-medium text-brand-600 hover:underline">See all</a>
            </div>

            @if ($upcoming->isEmpty())
                <p class="mt-6 text-sm text-gray-500">Nothing booked yet. Share your link and it will fill up here.</p>
            @else
                <ul role="list" class="mt-4 divide-y divide-gray-100">
                    @foreach ($upcoming as $booking)
                        @php($start = $booking->start_at->setTimezone($timezone))

                        <li class="flex items-center gap-4 py-3">
                            <div class="flex size-11 shrink-0 flex-col items-center justify-center rounded-lg border border-brand-100 bg-brand-50 text-brand-700">
                                <span class="text-[0.6rem] font-semibold tracking-wide uppercase">{{ $start->format('M') }}</span>
                                <span class="text-base leading-none font-semibold">{{ $start->format('j') }}</span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ $booking->eventType->name }}</p>
                                <p class="truncate text-xs text-gray-500">
                                    {{ $booking->customer_name }} &middot; {{ $start->format('D g:i A') }}
                                </p>
                            </div>

                            <span class="shrink-0 text-xs text-gray-400">{{ $booking->eventType->duration_minutes }} min</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur lg:col-span-2">
            <h2 class="text-sm font-semibold">Busiest days</h2>
            <p class="mt-1 text-xs text-gray-500">Confirmed bookings, last 30 days.</p>

            <ul role="list" class="mt-4 space-y-2.5">
                @foreach ($weekdayLoad as $day => $count)
                    <li class="flex items-center gap-3 text-xs">
                        <span class="w-8 shrink-0 text-gray-500">{{ $day }}</span>
                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100">
                            <span
                                class="block h-full rounded-full bg-brand-500"
                                style="width: {{ $count > 0 ? max(6, (int) round($count / $busiest * 100)) : 0 }}%"
                            ></span>
                        </span>
                        <span class="w-4 shrink-0 text-right font-medium text-gray-700">{{ $count }}</span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-5 border-t border-gray-100 pt-4 text-xs text-gray-500">
                Cancellation rate this month
                <span class="font-semibold text-gray-900">{{ $stats['cancellationRate'] }}%</span>
            </p>
        </div>
    </div>

    @if ($recent->isNotEmpty())
        <div class="mt-5 rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:200ms]">
            <h2 class="text-sm font-semibold">Recently finished</h2>

            <ul role="list" class="mt-3 divide-y divide-gray-100">
                @foreach ($recent as $booking)
                    @php($start = $booking->start_at->setTimezone($timezone))

                    <li class="flex items-center justify-between gap-4 py-2.5 text-sm">
                        <span class="min-w-0 truncate">
                            <span class="font-medium">{{ $booking->eventType->name }}</span>
                            <span class="text-gray-500"> with {{ $booking->customer_name }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-gray-400">{{ $start->format('j M, g:i A') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
