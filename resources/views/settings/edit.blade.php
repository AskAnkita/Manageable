@extends('app.layout')

@section('title', 'Settings')

@section('content')
    @php
        $defaultStart = '09:00';
        $defaultEnd = '17:00';
    @endphp

    <div class="animate-fade-up">
        <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Settings</h1>
        <p class="mt-1.5 text-sm text-gray-600">Your business details and the hours you are happy to meet in.</p>
    </div>

    <form
        method="POST"
        action="{{ route('settings.update') }}"
        data-dirty-form
        @if ($errors->hasAny(['name', 'business_name', 'notification_name', 'notification_email', 'timezone'])) data-editor-rejected @endif
        class="mt-6 rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:60ms] sm:p-6"
    >
        @csrf
        @method('PUT')

        <h2 class="text-sm font-semibold">Business details</h2>
        <p class="mt-1 text-xs text-gray-500">This is what guests see on your booking page and in emails.</p>

        <div class="mt-5 grid max-w-2xl gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="business_name" class="block text-sm font-medium">Business name</label>
                <input
                    id="business_name"
                    name="business_name"
                    type="text"
                    maxlength="120"
                    value="{{ old('business_name', $user->business_name) }}"
                    placeholder="{{ $user->name }}"
                    class="mt-1.5 block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                >
                <p class="mt-1.5 text-xs text-gray-500">Leave this empty to use your own name.</p>
                @error('business_name')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="name" class="block text-sm font-medium">Your name</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    required
                    maxlength="120"
                    value="{{ old('name', $user->name) }}"
                    class="mt-1.5 block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                >
                @error('name')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="timezone" class="block text-sm font-medium">Your time zone</label>
                <x-timezone-select
                    :groups="$timezones"
                    :selected="old('timezone', $user->timezone)"
                />
                <p class="mt-1.5 text-xs text-gray-500">Your hours are read in this zone.</p>
                @error('timezone')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <h3 class="mt-8 text-sm font-semibold">Where booking emails go</h3>
        <p class="mt-1 text-xs text-gray-500">
            Separate from your sign-in address. You still log in with
            <span class="font-medium text-gray-700">{{ $user->email }}</span>, which is not changed here.
        </p>

        <div class="mt-5 grid max-w-2xl gap-5 sm:grid-cols-2">
            <div>
                <label for="notification_name" class="block text-sm font-medium">Contact name</label>
                <input
                    id="notification_name"
                    name="notification_name"
                    type="text"
                    maxlength="120"
                    value="{{ old('notification_name', $user->notification_name) }}"
                    placeholder="{{ $user->name }}"
                    class="mt-1.5 block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                >
                @error('notification_name')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="notification_email" class="block text-sm font-medium">Notification email</label>
                <input
                    id="notification_email"
                    name="notification_email"
                    type="email"
                    maxlength="255"
                    value="{{ old('notification_email', $user->notification_email) }}"
                    placeholder="{{ $user->email }}"
                    class="mt-1.5 block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm backdrop-blur transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                >
                <p class="mt-1.5 text-xs text-gray-500">Empty means booking mail goes to your sign-in address.</p>
                @error('notification_email')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Live only once something has changed; the script turns it off on load. --}}
        <button type="submit" data-editor-save class="mt-6 inline-flex items-center justify-center rounded-md bg-gray-900 px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:hover:bg-gray-200">
            Save details
        </button>
    </form>


    <div id="branding" class="mt-5 flex flex-wrap items-center justify-between gap-4 scroll-mt-8 rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:80ms] sm:p-6">
        <div class="min-w-0">
            <h2 class="text-sm font-semibold">Booking page branding</h2>
            <p class="mt-1 text-xs text-gray-500">
                Your colour and logo, with a live preview of the page guests see.
            </p>

            <div class="mt-3 flex items-center gap-2 text-xs text-gray-500">
                <span class="size-5 rounded-md border border-gray-200" style="background-color: {{ $user->brand_accent }}" aria-hidden="true"></span>
                <span class="font-medium text-gray-700">{{ $user->brand_accent }}</span>
                <span aria-hidden="true">&middot;</span>
                <span>{{ $user->logo_url ? 'custom logo' : config('app.name').' mark' }}</span>
            </div>
        </div>

        <a
            href="{{ route('settings.branding.edit') }}"
            class="inline-flex shrink-0 items-center justify-center rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black"
        >
            Customise
        </a>
    </div>

    <div id="email-template" class="mt-5 flex flex-wrap items-center justify-between gap-4 scroll-mt-8 rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:90ms] sm:p-6">
        <div class="min-w-0">
            <h2 class="text-sm font-semibold">Confirmation email</h2>
            <p class="mt-1 text-xs text-gray-500">
                The wording and look of the email a guest gets when they book, with a live preview.
            </p>

            <div class="mt-3 flex items-center gap-2 text-xs text-gray-500">
                <span class="size-5 rounded-md border border-gray-200" style="background-color: {{ $user->email_theme['colours']['accent'] }}" aria-hidden="true"></span>
                <span class="font-medium text-gray-700">{{ $user->email_theme['scheme']->label() }}</span>
                <span aria-hidden="true">&middot;</span>
                <span class="truncate">&ldquo;{{ $user->email_theme['subject'] }}&rdquo;</span>
            </div>
        </div>

        <a
            href="{{ route('settings.email-template.edit') }}"
            class="inline-flex shrink-0 items-center justify-center rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black"
        >
            Customise
        </a>
    </div>

    <form
        id="availability"
        method="POST"
        action="{{ route('settings.availability.update') }}"
        data-dirty-form
        @if ($errors->hasAny(['days', 'days.*', 'start', 'start.*', 'end', 'end.*'])) data-editor-rejected @endif
        class="mt-5 scroll-mt-8 rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:100ms] sm:p-6"
    >
        @csrf
        @method('PUT')

        <h2 class="text-sm font-semibold">Working hours</h2>
        <p class="mt-1 text-xs text-gray-500">
            Times are in {{ $timezoneLabel }} ({{ $user->timezone }}). Slots are only offered inside these windows.
        </p>

        <ul role="list" class="mt-5 max-w-2xl divide-y divide-gray-100">
            @foreach ($days as $dayNumber => $dayName)
                @php
                    $rule = $rules->get($dayNumber);
                    $enabled = old("days.{$dayNumber}", $rule !== null);
                @endphp

                <li class="flex flex-wrap items-center gap-3 py-3">
                    <label class="flex w-36 shrink-0 items-center gap-2.5 text-sm">
                        <input
                            type="checkbox"
                            name="days[{{ $dayNumber }}]"
                            value="1"
                            @checked($enabled)
                            class="size-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
                        >
                        <span class="font-medium">{{ $dayName }}</span>
                    </label>

                    <div class="flex items-center gap-2 text-sm">
                        <input
                            type="time"
                            name="start[{{ $dayNumber }}]"
                            value="{{ old("start.{$dayNumber}", $rule ? substr($rule->start_time, 0, 5) : $defaultStart) }}"
                            aria-label="{{ $dayName }} start time"
                            class="rounded-md border border-gray-300 bg-white/80 px-2.5 py-1.5 text-sm shadow-sm transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                        >
                        <span class="text-gray-400">to</span>
                        <input
                            type="time"
                            name="end[{{ $dayNumber }}]"
                            value="{{ old("end.{$dayNumber}", $rule ? substr($rule->end_time, 0, 5) : $defaultEnd) }}"
                            aria-label="{{ $dayName }} end time"
                            class="rounded-md border border-gray-300 bg-white/80 px-2.5 py-1.5 text-sm shadow-sm transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                        >
                    </div>
                </li>
            @endforeach
        </ul>

        <button type="submit" data-editor-save class="mt-6 inline-flex items-center justify-center rounded-md bg-gray-900 px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:hover:bg-gray-200">
            Save hours
        </button>
    </form>

    <div class="mt-5 rounded-2xl border border-gray-200 bg-gray-50/70 p-5 backdrop-blur animate-fade-up [animation-delay:140ms] sm:p-6">
        <h2 class="text-sm font-semibold">Account</h2>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs tracking-wide text-gray-500 uppercase">Sign-in email</dt>
                <dd class="mt-0.5 text-gray-800">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-xs tracking-wide text-gray-500 uppercase">Plan</dt>
                <dd class="mt-0.5 text-gray-800">
                    {{ $user->currentPlan()->label() }} &middot;
                    <a href="{{ route('billing.index') }}" class="font-medium text-brand-600 hover:underline">Billing</a>
                </dd>
            </div>
        </dl>
        <p class="mt-3 text-xs text-gray-500">
            Changing your sign-in email or password is not in this release.
        </p>
    </div>
@endsection
