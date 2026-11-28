@extends('booking.layout')

@section('title', 'Book '.$eventType->name.' with '.$user->name)

@section('content')
    @if ($errors->any())
        <div class="mx-auto mb-4 flex w-full max-w-[48rem] items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-card animate-fade-up">
            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M12 8v5M12 16.5v.01"></path>
            </svg>
            {{ $errors->first() }}
        </div>
    @endif

    @if ($user->booking_theme['headline'])
        <p data-booking-headline class="mx-auto mb-5 max-w-[48rem] text-center text-lg font-semibold tracking-tight text-balance animate-fade-up">
            {{ $user->booking_theme['headline'] }}
        </p>
    @else
        <p data-booking-headline hidden class="mx-auto mb-5 max-w-[48rem] text-center text-lg font-semibold tracking-tight text-balance"></p>
    @endif

    @include('booking.partials.panel', ['panelClass' => 'mx-auto w-full max-w-[48rem] animate-fade-up'])

    <script>
        // Reload once in the visitor's own timezone, so every time shown is their own clock.
        (() => {
            const url = new URL(window.location.href);

            if (!url.searchParams.has('tz')) {
                url.searchParams.set('tz', Intl.DateTimeFormat().resolvedOptions().timeZone);
                window.location.replace(url.toString());
            }
        })();
    </script>
@endsection
