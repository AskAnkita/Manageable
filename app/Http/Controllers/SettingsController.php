<?php

namespace App\Http\Controllers;

use App\Enums\ColourScheme;
use App\Enums\ThemeCorners;
use App\Enums\ThemeFont;
use App\Models\User;
use App\Services\TimezoneCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Weekday keys as stored in availability_rules.day_of_week (0 = Sunday).
     */
    private const DAYS = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        0 => 'Sunday',
    ];

    public function edit(Request $request, TimezoneCatalog $timezones): View
    {
        $user = $request->user();

        return view('settings.edit', [
            'user' => $user,
            'days' => self::DAYS,
            'rules' => $user->availabilityRules()->get()->keyBy('day_of_week'),
            'timezones' => $timezones->grouped(old('timezone', $user->timezone)),
            'timezoneLabel' => $timezones->label($user->timezone),
        ]);
    }

    /**
     * The branding editor: the settings panel beside a live preview of the real
     * booking page. Without an event type there is nothing to preview yet.
     */
    public function editBranding(Request $request): View
    {
        $user = $request->user();
        $eventType = $user->eventTypes()->oldest('id')->first();

        return view('settings.branding', [
            'user' => $user,
            'schemes' => ColourScheme::cases(),
            'swatchLabels' => ColourScheme::swatchLabels(),
            'corners' => ThemeCorners::cases(),
            'fonts' => ThemeFont::cases(),
            'hasWorkingHours' => $user->availabilityRules()->exists(),
            'hidesNav' => true,
            'previewUrl' => $eventType
                ? route('booking.show', ['user' => $user, 'eventType' => $eventType->slug, 'preview' => 1])
                : null,
        ]);
    }

    /**
     * Save the booking page branding. Every plan may set the accent colour; the
     * logo upload is prohibited outright on a plan that does not include it, so
     * a hand-rolled request cannot slip a file past the paywall.
     */
    public function updateBranding(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'brand_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'scheme' => ['nullable', Rule::enum(ColourScheme::class)],
            'colours' => ['nullable', 'array'],
            'colours.*' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tint_dates' => ['nullable', 'boolean'],
            'corners' => ['nullable', Rule::enum(ThemeCorners::class)],
            'font' => ['nullable', Rule::enum(ThemeFont::class)],
            'headline' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'boolean'],
            'logo' => [
                Rule::prohibitedIf(! $user->canUploadLogo()),
                'nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:1024',
            ],
            'remove_logo' => ['nullable', 'boolean'],
            'continue_to' => ['nullable', 'string', 'max:255', 'regex:/^\/(?!\/)\S*$/'],
        ], [
            'brand_color.regex' => 'Pick a colour, or type one as a six-digit hex value such as #4f46e5.',
            'logo.prohibited' => 'Uploading your own logo is part of the Starter plan.',
        ]);

        $attributes = [];
        $scheme = ColourScheme::tryFrom($validated['scheme'] ?? '') ?? User::DEFAULT_SCHEME;

        // Only what the form actually posted is written, so saving the colours
        // leaves the logo alone and vice versa.
        if ($request->has('brand_color')) {
            $accent = strtolower((string) ($validated['brand_color'] ?? ''));

            $attributes['brand_color'] = ($accent === '' || $accent === $scheme->colours()['accent'])
                ? null
                : $accent;
        }

        if ($request->hasAny(['scheme', 'colours', 'tint_dates', 'corners', 'font', 'headline', 'note'])) {
            // Only colours that differ from the scheme are stored, so switching
            // scheme later brings all of its own colours with it.
            $colours = collect($validated['colours'] ?? [])
                ->only(array_keys($scheme->colours()))
                ->map(fn (?string $colour): string => strtolower((string) $colour))
                ->filter(fn (string $colour, string $key): bool => $colour !== '' && $colour !== $scheme->colours()[$key])
                ->all();

            $attributes['booking_theme'] = [
                'scheme' => $scheme->value,
                'colours' => $colours,
                'tint_dates' => $request->boolean('tint_dates'),
                'corners' => $validated['corners'] ?? ThemeCorners::Soft->value,
                'font' => $validated['font'] ?? ThemeFont::Sans->value,
                'headline' => $validated['headline'] ?? null,
                'note' => $request->boolean('note'),
            ];
        }

        if ($request->boolean('remove_logo') || $request->hasFile('logo')) {
            if ($user->logo_path) {
                Storage::disk('public')->delete($user->logo_path);
            }

            $attributes['logo_path'] = $request->hasFile('logo')
                ? $request->file('logo')->store('logos', 'public')
                : null;
        }

        $user->update($attributes);

        return redirect()->to($validated['continue_to'] ?? route('settings.branding.edit'))
            ->with('status', 'Your booking page branding has been saved.');
    }

    /**
     * Save the business profile. The account's sign-in email is deliberately not
     * editable here: `notification_email` is only where booking mail is sent.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'business_name' => ['nullable', 'string', 'max:120'],
            'notification_name' => ['nullable', 'string', 'max:120'],
            'notification_email' => ['nullable', 'email', 'max:255'],
            'timezone' => ['required', 'string', 'timezone'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings.edit')
            ->with('status', 'Your business details have been saved.');
    }

    /**
     * Replace the weekly working hours. A day with its checkbox off is simply
     * left out, which removes any rule that day previously had.
     */
    public function updateAvailability(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'days' => ['array'],
            'days.*' => ['boolean'],
            'start' => ['array'],
            'start.*' => ['nullable', 'date_format:H:i'],
            'end' => ['array'],
            'end.*' => ['nullable', 'date_format:H:i'],
        ]);

        $user = $request->user();
        $kept = [];

        foreach (array_keys(self::DAYS) as $day) {
            if (! (bool) ($validated['days'][$day] ?? false)) {
                continue;
            }

            $start = $validated['start'][$day] ?? null;
            $end = $validated['end'][$day] ?? null;

            if ($start === null || $end === null || $end <= $start) {
                continue;
            }

            // Stored as H:i:s so the value reads the same whether the driver
            // coerces TIME columns (MariaDB) or keeps the string as given (SQLite).
            $user->availabilityRules()->updateOrCreate(
                ['day_of_week' => $day],
                ['start_time' => $start.':00', 'end_time' => $end.':00'],
            );

            $kept[] = $day;
        }

        $user->availabilityRules()
            ->when($kept !== [], fn ($query) => $query->whereNotIn('day_of_week', $kept))
            ->delete();

        return redirect()->route('settings.edit')->with([
            'status' => $kept === []
                ? 'Your working hours are cleared, so no times are being offered.'
                : 'Your working hours have been saved.',
            'statusAnchor' => 'availability',
        ]);
    }
}
