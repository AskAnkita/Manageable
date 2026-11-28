{{--
    The branding editor: the controls down one side, the live booking page beside
    them, one Save for the lot. It wears the dashboard's own styling; only what
    is inside the preview frame wears the booking page's theme.
--}}
@extends('app.layout')

@section('title', 'Branding')

@php
    $theme = $user->booking_theme;

    /** Every control is a radio styled as a card, so the whole editor works without JavaScript too. */
    $optionClass = 'cursor-pointer rounded-xl border border-gray-200 bg-white/70 px-3 py-2.5 text-xs font-medium text-gray-600 transition-colors hover:border-gray-300 has-checked:border-gray-900 has-checked:bg-gray-900 has-checked:text-white';
@endphp

@section('content')
    <div class="flex items-start gap-3 animate-fade-up">
        {{-- The way back. With the dashboard nav hidden here, this is the exit. --}}
        <a
            href="{{ route('settings.edit') }}#branding"
            aria-label="Back to settings"
            title="Back to settings"
            class="mt-1 inline-flex size-9 shrink-0 items-center justify-center rounded-full border border-gray-300 bg-white/70 text-gray-500 backdrop-blur transition-colors hover:border-gray-900 hover:text-gray-900 sm:mt-1.5"
        >
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 18l-6-6 6-6"></path>
            </svg>
        </a>

        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Booking page branding</h1>
            <p class="mt-1.5 text-sm text-gray-600">
                Every change shows in the preview straight away. Nothing is live until you save.
            </p>
        </div>
    </div>

    <form
        method="POST"
        action="{{ route('settings.branding.update') }}"
        enctype="multipart/form-data"
        data-theme-editor
        data-saved-logo="{{ $user->logo_url }}"
        @if ($errors->any()) data-editor-rejected @endif
        class="mt-6 grid items-start gap-5 lg:grid-cols-[22rem_minmax(0,1fr)]"
    >
        @csrf

        {{-- Where to land after a save made on the way out; empty for an ordinary save. --}}
        <input type="hidden" name="continue_to" data-editor-continue value="">

        {{--
            The options outgrow the screen as they are added to, so the panel
            scrolls on its own and the preview stays put beside it.
        --}}
        <div class="flex flex-col gap-5 lg:sticky lg:top-8 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto lg:pr-1 lg:[scrollbar-width:thin]">
            <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:60ms] sm:p-6">
                <h2 class="text-sm font-semibold">Colour scheme</h2>
                <p class="mt-1 text-xs text-gray-500">
                    Pick a scheme for the card, then change any colour in it on its own.
                </p>

                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($schemes as $scheme)
                        @php($swatch = $scheme->colours())
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 p-2 transition-colors hover:border-gray-300 has-checked:border-gray-900 has-checked:ring-1 has-checked:ring-gray-900">
                            <input
                                type="radio"
                                name="scheme"
                                value="{{ $scheme->value }}"
                                @checked($theme['scheme'] === $scheme)
                                data-scheme="{{ json_encode($swatch) }}"
                                class="sr-only"
                            >

                            <span
                                class="flex size-11 shrink-0 flex-col items-center justify-center gap-1 rounded-lg border"
                                style="background-color: {{ $swatch['card'] }}; border-color: {{ $swatch['line'] }}; color: {{ $swatch['ink'] }}"
                                aria-hidden="true"
                            >
                                <span class="text-xs font-semibold">Aa</span>
                                <span class="flex gap-1">
                                    <span class="h-1.5 w-3.5 rounded-full" style="background-color: {{ $swatch['accent'] }}"></span>
                                    <span class="h-1.5 w-3.5 rounded-full" style="background-color: {{ $swatch['available'] }}"></span>
                                </span>
                            </span>

                            <span class="text-sm font-medium">{{ $scheme->label() }}</span>
                        </label>
                    @endforeach
                </div>

                <details class="mt-4 rounded-xl border border-gray-200 bg-gray-50/60 p-3" data-colour-editor>
                    <summary class="cursor-pointer list-none text-xs font-semibold text-gray-700 [&::-webkit-details-marker]:hidden">
                        Edit the colours in this scheme
                    </summary>

                    <div class="mt-3 grid gap-2">
                        @foreach ($swatchLabels as $key => $label)
                            <div class="flex items-center justify-between gap-3 rounded-lg bg-white/80 px-2.5 py-2">
                                <label for="colour-{{ $key }}" class="text-xs font-medium text-gray-700">{{ $label }}</label>

                                <span class="flex items-center gap-2">
                                    <span data-colour-label="{{ $key }}" class="font-mono text-[0.625rem] text-gray-400">{{ $theme['colours'][$key] }}</span>
                                    <input
                                        id="colour-{{ $key }}"
                                        type="color"
                                        name="{{ $key === 'accent' ? 'brand_color' : "colours[{$key}]" }}"
                                        value="{{ $theme['colours'][$key] }}"
                                        data-colour="{{ $key }}"
                                        class="size-7 cursor-pointer rounded border border-gray-300 bg-white p-0.5"
                                    >
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        data-colour-reset
                        class="mt-3 text-xs font-medium text-gray-500 underline-offset-2 transition-colors hover:text-gray-900 hover:underline"
                    >
                        Put this scheme's colours back
                    </button>
                </details>

                @error('brand_color')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                @error('colours.*')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:90ms] sm:p-6">
                <h2 class="text-sm font-semibold">Appearance</h2>

                <label class="mt-4 flex items-start gap-2.5 text-xs text-gray-600">
                    <input
                        type="checkbox"
                        name="tint_dates"
                        value="1"
                        @checked($theme['tint_dates'])
                        data-theme-option
                        data-reloads-preview
                        class="mt-0.5 size-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
                    >
                    <span>Tint every date that has times. Off, only the date a guest picks is filled in.</span>
                </label>

                <p class="mt-5 text-xs font-medium tracking-wide text-gray-500 uppercase">Corners</p>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach ($corners as $corner)
                        <label class="{{ $optionClass }} text-center">
                            <input type="radio" name="corners" value="{{ $corner->value }}" @checked($theme['corners'] === $corner) class="sr-only" data-theme-option>
                            {{ $corner->label() }}
                        </label>
                    @endforeach
                </div>

                <p class="mt-5 text-xs font-medium tracking-wide text-gray-500 uppercase">Typeface</p>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @foreach ($fonts as $font)
                        <label class="{{ $optionClass }} text-center" style="font-family: {{ $font->stack() }}">
                            <input type="radio" name="font" value="{{ $font->value }}" @checked($theme['font'] === $font) class="sr-only" data-theme-option>
                            {{ $font->label() }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:120ms] sm:p-6">
                <h2 class="text-sm font-semibold">Words on the page</h2>

                <label for="headline" class="mt-4 block text-xs font-medium text-gray-700">Headline above the card</label>
                <input
                    id="headline"
                    name="headline"
                    type="text"
                    maxlength="120"
                    value="{{ old('headline', $theme['headline']) }}"
                    placeholder="Book a time with {{ $user->display_name }}"
                    data-theme-headline
                    class="mt-1.5 block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none"
                >
                <p class="mt-1.5 text-xs text-gray-500">Leave it empty to show the card on its own.</p>
                @error('headline')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror

                <label class="mt-4 flex items-start gap-2.5 text-xs text-gray-600">
                    <input
                        type="checkbox"
                        name="note"
                        value="1"
                        @checked($theme['note'])
                        data-theme-note
                        class="mt-0.5 size-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
                    >
                    <span>Show the &ldquo;live availability&rdquo; line along the bottom of the card</span>
                </label>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:150ms] sm:p-6">
                <h2 class="text-sm font-semibold">Your logo</h2>

                @if ($user->canUploadLogo())
                    <p class="mt-1 text-xs text-gray-500">
                        Shown in place of the {{ config('app.name') }} mark. PNG, JPG, WebP or SVG, up to 1&nbsp;MB.
                    </p>

                    <div class="mt-4 flex items-center gap-3">
                        <span class="flex h-12 w-24 shrink-0 items-center justify-center overflow-hidden rounded-md border border-gray-200 bg-white/80">
                            <img
                                data-logo-preview
                                src="{{ $user->logo_url ?? '' }}"
                                alt=""
                                @unless ($user->logo_url) hidden @endunless
                                class="max-h-10 max-w-20 object-contain"
                            >
                            <span data-logo-empty @if ($user->logo_url) hidden @endif class="text-[0.625rem] text-gray-400">No logo</span>
                        </span>

                        <input
                            id="logo"
                            name="logo"
                            type="file"
                            accept="image/png,image/jpeg,image/webp,image/svg+xml"
                            data-logo-input
                            aria-label="Logo image"
                            class="min-w-0 flex-1 text-xs text-gray-600 file:mr-3 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-xs file:font-medium file:text-gray-700 hover:file:border-gray-900"
                        >
                    </div>

                    @if ($user->logo_url)
                        <label class="mt-3 flex items-center gap-2 text-xs text-gray-600">
                            <input type="checkbox" name="remove_logo" value="1" data-logo-remove class="size-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                            Remove it and show the {{ config('app.name') }} mark again
                        </label>
                    @endif

                    @error('logo')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                @else
                    <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50/70 p-4">
                        <p class="text-xs text-gray-600">
                            On {{ $user->currentPlan()->label() }} you choose the colour, mode, background, corners, typeface and wording.
                            Your own logo comes with Starter.
                        </p>
                        <a
                            href="{{ route('billing.index') }}"
                            class="mt-3 inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:border-gray-900 hover:text-gray-900"
                        >
                            See Starter
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm backdrop-blur animate-fade-up [animation-delay:100ms] lg:sticky lg:top-8 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">Live preview</p>

                <div class="flex items-center gap-2">
                    @if ($previewUrl)
                        <div class="flex items-center gap-1 rounded-lg border border-gray-200 bg-gray-50/80 p-1" role="group" aria-label="Preview size">
                            <button
                                type="button"
                                data-preview-size="desktop"
                                aria-pressed="true"
                                class="rounded-md px-2.5 py-1 text-xs font-medium text-gray-500 transition-colors aria-pressed:bg-white aria-pressed:text-gray-900 aria-pressed:shadow-sm"
                            >
                                Desktop
                            </button>
                            <button
                                type="button"
                                data-preview-size="mobile"
                                aria-pressed="false"
                                class="rounded-md px-2.5 py-1 text-xs font-medium text-gray-500 transition-colors aria-pressed:bg-white aria-pressed:text-gray-900 aria-pressed:shadow-sm"
                            >
                                Mobile
                            </button>
                        </div>
                    @endif

                    <p data-editor-dirty hidden class="text-xs text-gray-500">Unsaved changes</p>

                    {{--
                        Enabled only once something has actually changed; the
                        editor turns it off on load, so it stays usable without
                        JavaScript.
                    --}}
                    <button
                        type="submit"
                        data-editor-save
                        class="inline-flex items-center justify-center rounded-md bg-gray-900 px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:hover:bg-gray-200"
                    >
                        Save
                    </button>
                </div>
            </div>

            @if ($previewUrl)
                @unless ($hasWorkingHours)
                    <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs text-amber-900">
                        The times below are samples, shown only to you: you have no working hours set yet, so guests
                        would see an empty page.
                        <a href="{{ route('settings.edit') }}#availability" class="font-semibold underline underline-offset-2">Set your hours</a>
                        to go live.
                    </p>
                @endunless

                {{--
                    The page is rendered at a real desktop or phone width and scaled
                    to fit, so the preview is laid out exactly as a guest sees it
                    rather than squeezed into this column.
                --}}
                <div
                    data-preview-stage
                    class="relative mt-3 h-[34rem] w-full overflow-hidden rounded-xl border border-gray-200 bg-white"
                >
                    <iframe
                        data-theme-preview
                        src="{{ $previewUrl }}"
                        title="Live preview of your booking page"
                        class="absolute top-0 left-0 origin-top-left border-0"
                    ></iframe>
                </div>

                <p class="mt-3 text-xs text-gray-500">
                    Your real page at
                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="font-medium text-gray-700 underline-offset-2 hover:underline">your booking link</a>,
                    shown without its header and footer.
                </p>
            @else
                <div class="mt-3 flex h-[34rem] flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50/60 p-10 text-center">
                    <p class="text-sm font-semibold">Nothing to preview yet</p>
                    <p class="mt-1 text-sm text-gray-500">Create an event type and your booking page will appear here.</p>
                    <a
                        href="{{ route('event-types.create') }}"
                        class="mt-4 inline-flex items-center justify-center rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-black"
                    >
                        New event type
                    </a>
                </div>
            @endif
        </div>

        {{--
            The way out, when the editor has changes in hand: save them on the
            way, drop them, or stay. Escape keeps editing, like any dialog.
        --}}
        <dialog
            data-editor-guard
            aria-labelledby="unsaved-changes-title"
            class="m-auto w-[min(26rem,calc(100vw-2rem))] rounded-2xl border border-gray-200 bg-white p-5 text-gray-900 shadow-xl backdrop:bg-gray-900/40 sm:p-6"
        >
            <h2 id="unsaved-changes-title" class="text-sm font-semibold">You have unsaved changes</h2>
            <p class="mt-1.5 text-sm text-gray-600">
                Your branding has changed since the last save. Nothing is live on your booking page until you save it.
            </p>

            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    data-guard-stay
                    class="inline-flex items-center justify-center rounded-md px-4 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900"
                >
                    Keep editing
                </button>

                <button
                    type="button"
                    data-guard-leave
                    class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:border-gray-900 hover:text-gray-900"
                >
                    Leave without saving
                </button>

                <button
                    type="button"
                    data-guard-save
                    class="inline-flex items-center justify-center rounded-md bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black"
                >
                    Save and leave
                </button>
            </div>
        </dialog>
    </form>
@endsection
