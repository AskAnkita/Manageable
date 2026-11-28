@extends('app.layout')

@section('title', 'Billing')

@section('content')
    @php
        $peak = collect($monthlyVolume)->max('count') ?: 1;
    @endphp

    <div class="animate-fade-up">
        <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Billing</h1>
        <p class="mt-1.5 text-sm text-gray-600">Your plan, what you are using, and how your bookings have moved.</p>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white/85 shadow-xl shadow-brand-900/5 backdrop-blur animate-fade-up [animation-delay:60ms]">
        <div class="h-1 bg-gradient-to-r from-brand-600 via-brand-500 to-sky-400" aria-hidden="true"></div>

        <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <p class="text-xs font-medium tracking-wide text-brand-700 uppercase">Current plan</p>
                <p class="mt-1.5 flex items-baseline gap-2">
                    <span class="text-2xl font-semibold tracking-tight">{{ $plan->label() }}</span>
                    <span class="text-sm text-gray-500">
                        @if ($plan->monthlyPrice() === 0)
                            $0 forever
                        @else
                            ${{ $plan->monthlyPrice() }} per month
                        @endif
                    </span>
                </p>
                <p class="mt-1 text-sm text-gray-600">{{ $plan->summary() }}</p>
                <p class="mt-2 text-xs text-gray-500">On this plan since {{ $startedAt?->format('j F Y') }}.</p>
            </div>

            @if ($plan === \App\Enums\Plan::Free)
                <a
                    href="{{ route('pricing') }}"
                    class="inline-flex shrink-0 items-center justify-center rounded-md bg-gray-900 px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black"
                >
                    See Starter
                </a>
            @endif
        </div>
    </div>

    <p class="mt-4 flex items-start gap-2.5 rounded-xl border border-gray-200 bg-gray-50/80 px-4 py-3 text-xs text-gray-600 backdrop-blur animate-fade-up [animation-delay:80ms]">
        <svg class="mt-0.5 size-3.5 shrink-0 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M12 16v-5M12 8h.01"></path>
        </svg>
        <span>
            Card payments are not switched on yet, so nothing here charges you and no invoices are raised.
            Everything below is real usage from your account.
        </span>
    </p>

    <div class="mt-6 grid gap-3 animate-fade-up [animation-delay:100ms] sm:grid-cols-3">
        @foreach ($usage as $item)
            @php
                $percent = $item['limit'] !== null && $item['limit'] > 0
                    ? min(100, (int) round($item['used'] / $item['limit'] * 100))
                    : null;
                $atLimit = $item['limit'] !== null && $item['used'] >= $item['limit'];
            @endphp

            <a href="{{ $item['href'] }}" class="group rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm backdrop-blur transition-colors hover:border-gray-900">
                <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">{{ $item['label'] }}</p>
                <p class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-2xl leading-none font-semibold tracking-tight">{{ $item['used'] }}</span>
                    <span class="text-sm text-gray-400">
                        @if ($item['limit'] === null)
                            / unlimited
                        @else
                            / {{ $item['limit'] }}
                        @endif
                    </span>
                </p>

                @if ($percent !== null)
                    <span class="mt-3 block h-1.5 overflow-hidden rounded-full bg-gray-100">
                        <span @class([
                            'block h-full rounded-full',
                            'bg-amber-500' => $atLimit,
                            'bg-brand-500' => ! $atLimit,
                        ]) style="width: {{ $percent }}%"></span>
                    </span>
                    @if ($atLimit)
                        <p class="mt-2 text-xs font-medium text-amber-700">Limit reached on this plan.</p>
                    @endif
                @else
                    <p class="mt-3 text-xs text-gray-500">No cap on any plan.</p>
                @endif
            </a>
        @endforeach
    </div>

    <div class="mt-5 rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:140ms]">
        <h2 class="text-sm font-semibold">Booking volume</h2>
        <p class="mt-1 text-xs text-gray-500">Confirmed bookings in each of the last six months.</p>

        <div class="mt-5 flex items-end gap-3" role="img" aria-label="Bookings per month for the last six months">
            @foreach ($monthlyVolume as $month)
                <div class="flex flex-1 flex-col items-center gap-2">
                    <span class="text-xs font-medium text-gray-700">{{ $month['count'] }}</span>
                    <span
                        class="w-full rounded-t-md bg-brand-500/85"
                        style="height: {{ $month['count'] > 0 ? max(6, (int) round($month['count'] / $peak * 96)) : 2 }}px"
                    ></span>
                    <span class="text-xs text-gray-500">{{ $month['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-5 grid gap-5 animate-fade-up [animation-delay:180ms] lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur">
            <h2 class="text-sm font-semibold">What each plan allows</h2>

            <table class="mt-4 w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-left text-xs tracking-wide text-gray-500 uppercase">
                        <th scope="col" class="pb-2 font-medium">&nbsp;</th>
                        @foreach ($plans as $option)
                            <th scope="col" @class(['pb-2 text-right font-medium', 'text-gray-900' => $option === $plan])>
                                {{ $option->label() }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <th scope="row" class="py-2.5 text-left font-normal text-gray-600">Price</th>
                        @foreach ($plans as $option)
                            <td class="py-2.5 text-right">
                                {{ $option->monthlyPrice() === 0 ? 'Free' : '$'.$option->monthlyPrice().'/mo' }}
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="py-2.5 text-left font-normal text-gray-600">Event types</th>
                        @foreach ($plans as $option)
                            <td class="py-2.5 text-right">{{ $option->eventTypeLimit() ?? 'Unlimited' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="py-2.5 text-left font-normal text-gray-600">API credentials</th>
                        @foreach ($plans as $option)
                            <td class="py-2.5 text-right">{{ $option->apiCredentialLimit() }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="py-2.5 text-left font-normal text-gray-600">Bookings</th>
                        @foreach ($plans as $option)
                            <td class="py-2.5 text-right">Unlimited</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" class="py-2.5 text-left font-normal text-gray-600">{{ config('app.name') }} badge</th>
                        @foreach ($plans as $option)
                            <td class="py-2.5 text-right">{{ $option->showsBadge() ? 'Shown' : 'Removed' }}</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur">
            <h2 class="text-sm font-semibold">Invoices</h2>

            @if ($invoices === [])
                <div class="mt-4 rounded-xl border border-dashed border-gray-300 bg-white/60 p-8 text-center">
                    <p class="text-sm text-gray-600">No invoices yet.</p>
                    <p class="mt-1.5 text-xs text-gray-500">
                        They will appear here once paid plans go live.
                    </p>
                </div>
            @endif

            <h3 class="mt-6 text-xs font-semibold tracking-wide text-gray-500 uppercase">Billing contact</h3>
            <p class="mt-2 text-sm text-gray-700">{{ auth()->user()->display_name }}</p>
            <p class="text-sm text-gray-500">{{ auth()->user()->booking_notification_email }}</p>
            <a href="{{ route('settings.edit') }}" class="mt-2 inline-block text-xs font-medium text-brand-600 hover:underline">
                Change in settings
            </a>
        </div>
    </div>
@endsection
