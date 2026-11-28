@extends('app.layout')

@section('title', 'Events')

@section('content')
    @php($user = auth()->user())

    <div class="flex flex-col gap-4 animate-fade-up sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Events</h1>
            <p class="mt-1.5 text-sm text-gray-600">
                The kinds of meeting people can book. Each one has its own link.
            </p>
        </div>

        @if ($canCreate)
            <a
                href="{{ route('event-types.create') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14"></path>
                </svg>
                New event
            </a>
        @else
            <a
                href="{{ route('billing.index') }}"
                class="inline-flex shrink-0 items-center justify-center rounded-md border border-gray-300 px-4 py-2.5 text-sm font-medium transition-colors hover:border-gray-900"
            >
                Upgrade to add more
            </a>
        @endif
    </div>

    @if (! $hasAvailability)
        <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-sm text-amber-900 backdrop-blur animate-fade-up">
            You have no working hours set, so no times are being offered yet.
            <a href="{{ route('settings.edit') }}#availability" class="font-medium underline underline-offset-2">Set your hours</a>.
        </p>
    @endif

    <div class="mt-6 animate-fade-up [animation-delay:80ms]">
        @if ($eventTypes->isEmpty())
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white/60 p-10 text-center backdrop-blur">
                <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 7v5l3 2"></path>
                        <circle cx="12" cy="12" r="9"></circle>
                    </svg>
                </span>
                <p class="mt-4 text-sm text-gray-600">
                    No events yet. Add one — say a 30 minute intro call — and you will have a link to share.
                </p>
                <a href="{{ route('event-types.create') }}" class="mt-5 inline-flex items-center justify-center rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black">
                    Add your first event
                </a>
            </div>
        @else
            <ul role="list" class="divide-y divide-gray-200/80 overflow-hidden rounded-2xl border border-gray-200 bg-white/80 shadow-sm backdrop-blur">
                @foreach ($eventTypes as $eventType)
                    @php($link = route('booking.show', ['user' => $user, 'eventType' => $eventType->slug]))

                    <li class="flex flex-col gap-4 p-5 transition-colors hover:bg-white sm:flex-row sm:items-center sm:gap-5">
                        <div @class([
                            'flex size-12 shrink-0 flex-col items-center justify-center rounded-xl border text-center',
                            'border-gray-200 bg-gray-50 text-gray-400' => ! $eventType->is_active,
                            'border-brand-100 bg-brand-50 text-brand-700' => $eventType->is_active,
                        ])>
                            <span class="text-base leading-none font-semibold">{{ $eventType->duration_minutes }}</span>
                            <span class="text-[0.6rem] tracking-wide uppercase">min</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 font-medium">
                                <span class="truncate">{{ $eventType->name }}</span>
                                @unless ($eventType->is_active)
                                    <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500">Paused</span>
                                @endunless
                            </p>
                            <p class="mt-1 truncate font-mono text-xs text-gray-500">{{ $link }}</p>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ $eventType->buffer_minutes }} min buffer &middot;
                                {{ $eventType->upcoming_bookings_count }} upcoming booking{{ $eventType->upcoming_bookings_count === 1 ? '' : 's' }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ $link }}" class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium transition-colors hover:border-gray-900">
                                View
                            </a>
                            <a href="{{ route('event-types.edit', $eventType) }}" class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium transition-colors hover:border-gray-900">
                                Edit
                            </a>
                            <form
                                method="POST"
                                action="{{ route('event-types.destroy', $eventType) }}"
                                onsubmit="return confirm('Delete “{{ $eventType->name }}”? Its bookings are deleted too, and the link stops working.')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-red-600 transition-colors hover:border-red-400 hover:bg-red-50">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($eventTypeLimit !== null)
                <p class="mt-4 text-xs text-gray-500">
                    {{ $eventTypes->count() }} of {{ $eventTypeLimit }} event type{{ $eventTypeLimit === 1 ? '' : 's' }} on the
                    {{ $user->currentPlan()->label() }} plan.
                    <a href="{{ route('billing.index') }}" class="font-medium text-brand-600 hover:underline">See plans</a>.
                </p>
            @endif
        @endif
    </div>
@endsection
