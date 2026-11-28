{{--
    The confirmation email editor: the controls down one side, the real email
    beside them, one Save for the lot — the same shape as the booking page's
    branding editor.

    The preview frame is the email rendered by the server, re-rendered as
    controls are touched, because an email is painted with literal inline values
    rather than the custom properties a browser-side repaint could swap.
--}}
@extends('app.layout')

@section('title', 'Confirmation email')

@php
    /** Every control is a radio styled as a card, so the whole editor works without JavaScript too. */
    $optionClass = 'cursor-pointer rounded-xl border border-gray-200 bg-white/70 px-3 py-2.5 text-xs font-medium text-gray-600 transition-colors hover:border-gray-300 has-checked:border-gray-900 has-checked:bg-gray-900 has-checked:text-white';
    $fieldClass = 'mt-1.5 block w-full rounded-md border border-gray-300 bg-white/80 px-3 py-2.5 text-sm shadow-sm transition-colors focus:border-gray-900 focus:ring-0 focus:outline-none';
    $toggleClass = 'mt-0.5 size-4 shrink-0 rounded border-gray-300 text-gray-900 focus:ring-gray-900';

    /** What "Match my booking page" fills the colours in from. */
    $bookingColours = [
        'accent' => $bookingTheme['colours']['accent'],
        'card' => $bookingTheme['colours']['card'],
        'canvas' => $bookingTheme['colours']['card'],
        'ink' => $bookingTheme['colours']['ink'],
        'ink_soft' => $bookingTheme['colours']['ink_soft'],
        'line' => $bookingTheme['colours']['line'],
        'subtle' => $bookingTheme['colours']['available'],
    ];
@endphp

@section('content')
    <div class="flex items-start gap-3 animate-fade-up">
        {{-- The way back. With the dashboard nav hidden here, this is the exit. --}}
        <a
            href="{{ route('settings.edit') }}#email-template"
            aria-label="Back to settings"
            title="Back to settings"
            class="mt-1 inline-flex size-9 shrink-0 items-center justify-center rounded-full border border-gray-300 bg-white/70 text-gray-500 backdrop-blur transition-colors hover:border-gray-900 hover:text-gray-900 sm:mt-1.5"
        >
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 18l-6-6 6-6"></path>
            </svg>
        </a>

        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Confirmation email</h1>
            <p class="mt-1.5 text-sm text-gray-600">
                The email a guest receives the moment they book. Every change shows in the preview straight away.
                Nothing is live until you save.
            </p>
        </div>
    </div>

    <form
        method="POST"
        action="{{ route('settings.email-template.update') }}"
        data-email-editor
        data-preview-url="{{ route('settings.email-template.preview.draft') }}"
        data-booking-colours="{{ json_encode($bookingColours) }}"
        data-booking-corners="{{ $bookingTheme['corners']->value }}"
        data-booking-font="{{ $bookingTheme['font']->value }}"
        class="mt-6 grid items-start gap-5 lg:grid-cols-[22rem_minmax(0,1fr)]"
    >
        @csrf

        {{-- Where to land after a save made on the way out; empty for an ordinary save. --}}
        <input type="hidden" name="continue_to" data-editor-continue value="">

        <div class="flex flex-col gap-5">
            <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:60ms] sm:p-6">
                <h2 class="text-sm font-semibold">Colour scheme</h2>
                <p class="mt-1 text-xs text-gray-500">
                    Pick a scheme for the email, then change any colour in it on its own.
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
                                <span class="h-1.5 w-7 rounded-full" style="background-color: {{ $swatch['accent'] }}"></span>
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
                                        name="colours[{{ $key }}]"
                                        value="{{ $theme['colours'][$key] }}"
                                        data-colour="{{ $key }}"
                                        class="size-7 cursor-pointer rounded border border-gray-300 bg-white p-0.5"
                                    >
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2">
                        <button
                            type="button"
                            data-colour-reset
                            class="text-xs font-medium text-gray-500 underline-offset-2 transition-colors hover:text-gray-900 hover:underline"
                        >
                            Put this scheme's colours back
                        </button>

                        <button
                            type="button"
                            data-match-booking
                            class="text-xs font-medium text-gray-500 underline-offset-2 transition-colors hover:text-gray-900 hover:underline"
                        >
                            Match my booking page
                        </button>
                    </div>
                </details>

                @error('colours.*')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:90ms] sm:p-6">
                <h2 class="text-sm font-semibold">Appearance</h2>

                <p class="mt-4 text-xs font-medium tracking-wide text-gray-500 uppercase">Corners</p>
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

                <p class="mt-4 text-xs text-gray-500">
                    Mail clients only use the typefaces already on the reader's device, so the email falls back to
                    their own sans, serif or monospace face.
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:120ms] sm:p-6">
                <h2 class="text-sm font-semibold">Words in the email</h2>

                <label for="subject" class="mt-4 block text-xs font-medium text-gray-700">Subject line</label>
                <input
                    id="subject"
                    name="subject"
                    type="text"
                    maxlength="150"
                    value="{{ old('subject', $theme['subject']) }}"
                    placeholder="{{ $defaults['subject'] }}"
                    data-theme-words
                    class="{{ $fieldClass }}"
                >
                @error('subject')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror

                <label for="heading" class="mt-4 block text-xs font-medium text-gray-700">Heading</label>
                <input
                    id="heading"
                    name="heading"
                    type="text"
                    maxlength="120"
                    value="{{ old('heading', $theme['heading']) }}"
                    placeholder="{{ $defaults['heading'] }}"
                    data-theme-words
                    class="{{ $fieldClass }}"
                >
                @error('heading')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror

                <label for="intro" class="mt-4 block text-xs font-medium text-gray-700">Opening paragraph</label>
                <textarea
                    id="intro"
                    name="intro"
                    rows="3"
                    maxlength="500"
                    placeholder="{{ $defaults['intro'] }}"
                    data-theme-words
                    class="{{ $fieldClass }}"
                >{{ old('intro', $theme['intro']) }}</textarea>
                @error('intro')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror

                <label for="footer" class="mt-4 block text-xs font-medium text-gray-700">Closing line</label>
                <textarea
                    id="footer"
                    name="footer"
                    rows="2"
                    maxlength="300"
                    placeholder="{{ $defaults['footer'] }}"
                    data-theme-words
                    class="{{ $fieldClass }}"
                >{{ old('footer', $theme['footer']) }}</textarea>
                @error('footer')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror

                <details class="mt-4 rounded-xl border border-gray-200 bg-gray-50/60 p-3">
                    <summary class="cursor-pointer list-none text-xs font-semibold text-gray-700 [&::-webkit-details-marker]:hidden">
                        Placeholders you can use
                    </summary>

                    <dl class="mt-3 grid gap-1.5">
                        @foreach ($tokens as $placeholder => $description)
                            <div class="flex items-baseline gap-2">
                                <dt>
                                    <button
                                        type="button"
                                        data-copy="{{ $placeholder }}"
                                        data-copy-done="Copied"
                                        title="Copy this placeholder"
                                        class="rounded bg-white px-1.5 py-0.5 font-mono text-[0.625rem] text-gray-700 ring-1 ring-gray-200 transition-colors hover:ring-gray-900"
                                    >
                                        <span data-copy-label>{{ $placeholder }}</span>
                                    </button>
                                </dt>
                                <dd class="text-xs text-gray-500">{{ $description }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </details>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white/80 p-5 shadow-sm backdrop-blur animate-fade-up [animation-delay:150ms] sm:p-6">
                <h2 class="text-sm font-semibold">What the email carries</h2>

                <div class="mt-4 grid gap-3">
                    <label class="flex items-start gap-2.5 text-xs text-gray-600">
                        <input type="checkbox" name="details" value="1" @checked($theme['details']) data-theme-option class="{{ $toggleClass }}">
                        <span>The details table &mdash; when it is, who it is with, and who booked</span>
                    </label>

                    <label class="flex items-start gap-2.5 text-xs text-gray-600">
                        <input type="checkbox" name="calendar_button" value="1" @checked($theme['calendar_button']) data-theme-option class="{{ $toggleClass }}">
                        <span>An &ldquo;Add to calendar&rdquo; button</span>
                    </label>

                    <label class="flex items-start gap-2.5 text-xs text-gray-600">
                        <input type="checkbox" name="cancel_link" value="1" @checked($theme['cancel_link']) data-theme-option class="{{ $toggleClass }}">
                        <span>A link back to the guest's own booking page</span>
                    </label>

                    @if ($user->canUploadLogo())
                        <label class="flex items-start gap-2.5 text-xs text-gray-600">
                            <input type="checkbox" name="logo" value="1" @checked($theme['logo']) data-theme-option class="{{ $toggleClass }}">
                            <span>
                                Your logo at the top
                                @unless ($user->logo_url)
                                    &mdash; <a href="{{ route('settings.branding.edit') }}" class="font-medium text-gray-700 underline underline-offset-2">upload one first</a>
                                @endunless
                            </span>
                        </label>
                    @endif
                </div>

                @if ($user->currentPlan()->showsBadge())
                    <div class="mt-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4">
                        <p class="text-xs text-gray-600">
                            On {{ $user->currentPlan()->label() }} the email signs off with a
                            &ldquo;powered by {{ config('app.name') }}&rdquo; line. Starter sends it without.
                        </p>
                        <a
                            href="{{ route('billing.index') }}"
                            class="mt-3 inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:border-gray-900 hover:text-gray-900"
                        >
                            See Starter
                        </a>
                    </div>
                @else
                    <label class="mt-3 flex items-start gap-2.5 text-xs text-gray-600">
                        <input type="checkbox" name="badge" value="1" @checked($theme['badge']) data-theme-option class="{{ $toggleClass }}">
                        <span>A &ldquo;powered by {{ config('app.name') }}&rdquo; line at the bottom</span>
                    </label>
                @endif

                <p class="mt-4 text-xs text-gray-500">
                    The logo is the one from your
                    <a href="{{ route('settings.branding.edit') }}" class="font-medium text-gray-700 underline-offset-2 hover:underline">booking page branding</a>,
                    so you only upload it once.
                </p>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm backdrop-blur animate-fade-up [animation-delay:100ms] lg:sticky lg:top-8 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">Live preview</p>

                <div class="flex items-center gap-2">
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

                    <p data-editor-dirty hidden class="text-xs text-gray-500">Unsaved changes</p>

                    {{--
                        Save comes first in the markup so that pressing Enter in
                        a field saves rather than firing off a test, and the row
                        is reversed so it still reads as the rightmost button.
                    --}}
                    <div class="flex flex-row-reverse items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-md bg-gray-900 px-5 py-2.5 text-sm font-medium text-white transition-colors hover:bg-black"
                        >
                            Save
                        </button>

                        <button
                            type="submit"
                            formaction="{{ route('settings.email-template.test') }}"
                            class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3.5 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:border-gray-900 hover:text-gray-900"
                        >
                            Send me a test
                        </button>
                    </div>
                </div>
            </div>

            <p class="mt-3 text-xs text-gray-500">
                A sample booking, shown as the guest's mail client would lay it out. A test goes to
                <span class="font-medium text-gray-700">{{ $user->booking_notification_email }}</span>
                and sends what is on screen, saved or not.
            </p>

            {{--
                The email is rendered at a real desktop or phone width and scaled
                to fit, so the preview is laid out exactly as the guest reads it
                rather than squeezed into this column.
            --}}
            <div
                data-preview-stage
                class="relative mt-3 h-[34rem] w-full overflow-hidden rounded-xl border border-gray-200 bg-white"
            >
                <iframe
                    data-email-preview
                    src="{{ route('settings.email-template.preview') }}"
                    title="Live preview of your confirmation email"
                    class="absolute top-0 left-0 origin-top-left border-0"
                ></iframe>
            </div>
        </div>
    </form>
@endsection
