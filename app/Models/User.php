<?php

namespace App\Models;

use App\Enums\ColourScheme;
use App\Enums\EmailScheme;
use App\Enums\Plan;
use App\Enums\ThemeCorners;
use App\Enums\ThemeFont;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The accent the booking page falls back to when the owner has not picked one.
     */
    public const DEFAULT_BRAND_COLOR = '#4f46e5';

    /**
     * The scheme a booking page wears until the owner picks another.
     */
    public const DEFAULT_SCHEME = ColourScheme::Classic;

    /**
     * The scheme the confirmation email wears until the owner picks another.
     */
    public const DEFAULT_EMAIL_SCHEME = EmailScheme::Classic;

    protected $fillable = [
        'name', 'email', 'password', 'timezone',
        'business_name', 'notification_name', 'notification_email',
        'brand_color', 'logo_path', 'booking_theme', 'email_theme',
        'plan', 'plan_started_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'plan_started_at' => 'datetime',
            'password' => 'hashed',
            'plan' => Plan::class,
            'booking_theme' => 'array',
            'email_theme' => 'array',
        ];
    }

    /**
     * Up to two uppercase initials, used for the avatar in the account menu.
     */
    protected function initials(): Attribute
    {
        return Attribute::get(fn (): string => Str::of((string) $this->name)
            ->squish()
            ->explode(' ')
            ->take(2)
            ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
            ->implode('')
        );
    }

    /**
     * The name guests see on the booking page: the business name when one is set,
     * otherwise the owner's own name.
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => Str::of((string) $this->business_name)->trim()->value()
            ?: (string) $this->name);
    }

    /**
     * Where booking mail is sent. Falls back to the account email until the owner
     * nominates a different inbox in settings.
     */
    protected function bookingNotificationEmail(): Attribute
    {
        return Attribute::get(fn (): string => Str::of((string) $this->notification_email)->trim()->value()
            ?: (string) $this->email);
    }

    /**
     * The accent guests see, always a `#rrggbb` string.
     */
    protected function brandAccent(): Attribute
    {
        return Attribute::get(fn (): string => $this->booking_theme['colours']['accent']);
    }

    /**
     * The owner's uploaded logo, or null when the booking page should show the
     * product's own mark.
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->logo_path
            ? Storage::disk('public')->url($this->logo_path)
            : null);
    }

    /**
     * The owner's booking page theme, with every unset option falling back to
     * the product's own default.
     *
     * @return Attribute<array{scheme: ColourScheme, colours: array<string, string>, tint_dates: bool, corners: ThemeCorners, font: ThemeFont, headline: ?string, note: bool}, never>
     */
    protected function bookingTheme(): Attribute
    {
        return Attribute::get(function (): array {
            $saved = (array) ($this->attributes['booking_theme'] ?? null ? json_decode($this->attributes['booking_theme'], true) : []);

            $scheme = ColourScheme::tryFrom($saved['scheme'] ?? '') ?? self::DEFAULT_SCHEME;

            return [
                'scheme' => $scheme,
                'colours' => $this->mergeColours($scheme, (array) ($saved['colours'] ?? [])),
                'tint_dates' => (bool) ($saved['tint_dates'] ?? false),
                'corners' => ThemeCorners::tryFrom($saved['corners'] ?? '') ?? ThemeCorners::Soft,
                'font' => ThemeFont::tryFrom($saved['font'] ?? '') ?? ThemeFont::Sans,
                'headline' => Str::of((string) ($saved['headline'] ?? ''))->trim()->value() ?: null,
                'note' => (bool) ($saved['note'] ?? true),
            ];
        });
    }

    /**
     * The theme as CSS custom properties for the booking card itself: its
     * surfaces, its type, its corners and its accents. The card is painted
     * entirely from these tokens, so no part of the markup needs to know which
     * colour was picked, and the page around the card is left alone.
     */
    protected function bookingStyle(): Attribute
    {
        return Attribute::get(function (): string {
            $colours = $this->booking_theme['colours'];
            $card = $colours['card'];
            $accent = $colours['accent'];
            $contrast = self::isDarkColour($card) ? 'white' : 'black';

            $variables = [
                '--color-surface' => $card,
                '--color-subtle' => "color-mix(in oklab, {$card}, {$contrast} 5%)",
                '--color-line' => $colours['line'],
                '--color-line-strong' => "color-mix(in oklab, {$colours['line']}, {$colours['ink']} 25%)",
                '--color-ink' => $colours['ink'],
                '--color-ink-soft' => $colours['ink_soft'],
                '--color-ink-faint' => $colours['disabled'],
                '--color-dot' => $colours['dot'],
                '--color-brand-50' => $colours['available'],
                '--color-brand-100' => "color-mix(in oklab, {$colours['available']}, {$accent} 14%)",
                '--color-brand-500' => $accent,
                '--color-brand-600' => "color-mix(in oklab, {$accent}, black 14%)",
                '--color-brand-700' => $colours['available_ink'],
                '--shadow-control' => self::isDarkColour($card)
                    ? '0 0 0 1px rgb(255 255 255 / 0.14) inset, 0 1px 0 0 rgb(0 0 0 / 0.3)'
                    : '0 -1px 0 0 #b5b5b5 inset, 0 0 0 1px rgb(26 26 26 / 0.1) inset, 0 1px 0 0 rgb(26 26 26 / 0.05)',
                '--font-sans' => $this->booking_theme['font']->stack(),
                ...$this->booking_theme['corners']->radiusVariables(),
            ];

            return collect($variables)
                ->map(fn (string $value, string $property): string => "{$property}: {$value};")
                ->implode(' ');
        });
    }

    /**
     * What the page around the card inherits: the owner's accent and typeface,
     * but none of the card's own surfaces, so the page keeps its neutral canvas
     * whatever colour the card is painted.
     */
    protected function bookingPageStyle(): Attribute
    {
        return Attribute::get(function (): string {
            $accent = $this->booking_theme['colours']['accent'];

            return collect([
                '--color-brand-50' => "color-mix(in oklab, {$accent}, white 92%)",
                '--color-brand-100' => "color-mix(in oklab, {$accent}, white 84%)",
                '--color-brand-500' => $accent,
                '--color-brand-600' => "color-mix(in oklab, {$accent}, black 14%)",
                '--color-brand-700' => "color-mix(in oklab, {$accent}, black 28%)",
                '--font-sans' => $this->booking_theme['font']->stack(),
            ])
                ->map(fn (string $value, string $property): string => "{$property}: {$value};")
                ->implode(' ');
        });
    }

    /**
     * The owner's confirmation email template, with every unset option falling
     * back to the product's own default. Separate from `booking_theme` on
     * purpose: an owner's inbox-facing mail and their booking page are often
     * styled differently, and the editor offers one click to match them.
     *
     * @return Attribute<array{scheme: EmailScheme, colours: array<string, string>, corners: ThemeCorners, font: ThemeFont, subject: string, heading: string, intro: string, footer: string, logo: bool, details: bool, calendar_button: bool, cancel_link: bool, badge: bool}, never>
     */
    protected function emailTheme(): Attribute
    {
        return Attribute::get(function (): array {
            $saved = (array) ($this->attributes['email_theme'] ?? null
                ? json_decode($this->attributes['email_theme'], true)
                : []);

            $scheme = EmailScheme::tryFrom($saved['scheme'] ?? '') ?? self::DEFAULT_EMAIL_SCHEME;
            $words = fn (string $key): string => Str::of((string) ($saved[$key] ?? ''))->trim()->value()
                ?: self::defaultEmailWords()[$key];

            return [
                'scheme' => $scheme,
                'colours' => $this->mergeEmailColours($scheme, (array) ($saved['colours'] ?? [])),
                'corners' => ThemeCorners::tryFrom($saved['corners'] ?? '') ?? ThemeCorners::Soft,
                'font' => ThemeFont::tryFrom($saved['font'] ?? '') ?? ThemeFont::Sans,
                'subject' => $words('subject'),
                'heading' => $words('heading'),
                'intro' => $words('intro'),
                'footer' => $words('footer'),
                'logo' => (bool) ($saved['logo'] ?? true),
                'details' => (bool) ($saved['details'] ?? true),
                'calendar_button' => (bool) ($saved['calendar_button'] ?? true),
                'cancel_link' => (bool) ($saved['cancel_link'] ?? true),
                // The badge is the Free plan's price of admission, so it cannot
                // be switched off there however the stored document reads.
                'badge' => $this->currentPlan()->showsBadge()
                    ? true
                    : (bool) ($saved['badge'] ?? false),
            ];
        });
    }

    /**
     * The wording the confirmation email falls back to, with the placeholders
     * `App\Services\EmailTemplate` fills in left in place.
     *
     * @return array{subject: string, heading: string, intro: string, footer: string}
     */
    public static function defaultEmailWords(): array
    {
        return [
            'subject' => 'Your booking is confirmed: {{ event }}',
            'heading' => 'Booking confirmed',
            'intro' => 'Hi {{ name }}, your {{ event }} with {{ host }} is confirmed. Here are the details.',
            'footer' => 'Sent by {{ business }}. This link is private to your booking.',
        ];
    }

    /**
     * An email scheme's colours, with any the owner changed by hand laid over
     * the top. Unlike the booking page, the accent is kept inside the document:
     * `brand_color` paints the booking page, and the email is free to differ.
     *
     * @param  array<string, mixed>  $saved
     * @return array<string, string>
     */
    private function mergeEmailColours(EmailScheme $scheme, array $saved): array
    {
        $colours = $scheme->colours();

        foreach ($colours as $key => $default) {
            $value = Str::of((string) ($saved[$key] ?? ''))->trim()->lower()->value();

            if (preg_match('/^#[0-9a-f]{6}$/', $value) === 1) {
                $colours[$key] = $value;
            }
        }

        return $colours;
    }

    /**
     * A scheme's colours, with any the owner changed by hand laid over the top.
     * The owner's accent lives in its own column, so it wins over the scheme's.
     *
     * @param  array<string, mixed>  $saved
     * @return array<string, string>
     */
    private function mergeColours(ColourScheme $scheme, array $saved): array
    {
        $colours = $scheme->colours();

        foreach ($colours as $key => $default) {
            $value = Str::of((string) ($saved[$key] ?? ''))->trim()->lower()->value();

            if (preg_match('/^#[0-9a-f]{6}$/', $value) === 1) {
                $colours[$key] = $value;
            }
        }

        $accent = Str::of((string) $this->brand_color)->trim()->lower()->value();

        if (preg_match('/^#[0-9a-f]{6}$/', $accent) === 1) {
            $colours['accent'] = $accent;
        }

        return $colours;
    }

    /**
     * Whether type on this colour has to be light, by relative luminance.
     */
    public static function isDarkColour(string $hex): bool
    {
        $channels = str_split(ltrim($hex, '#'), 2);

        if (count($channels) !== 3) {
            return false;
        }

        $linear = static fn (string $channel): float => (static function (float $value): float {
            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        })(hexdec($channel) / 255);

        $luminance = 0.2126 * $linear($channels[0])
            + 0.7152 * $linear($channels[1])
            + 0.0722 * $linear($channels[2]);

        return $luminance < 0.4;
    }

    public function currentPlan(): Plan
    {
        return $this->plan ?? Plan::Free;
    }

    /**
     * Whether the plan still has room for another event type.
     */
    public function canCreateEventType(): bool
    {
        $limit = $this->currentPlan()->eventTypeLimit();

        return $limit === null || $this->eventTypes()->count() < $limit;
    }

    /**
     * Whether the plan may replace the booking page mark with its own logo.
     */
    public function canUploadLogo(): bool
    {
        return $this->currentPlan()->canUploadLogo();
    }

    /**
     * Whether the plan still has room for another live API credential.
     */
    public function canCreateApiCredential(): bool
    {
        return $this->apiCredentials()->active()->count() < $this->currentPlan()->apiCredentialLimit();
    }

    public function googleAccount(): HasOne
    {
        return $this->hasOne(GoogleAccount::class);
    }

    public function eventTypes(): HasMany
    {
        return $this->hasMany(EventType::class);
    }

    public function availabilityRules(): HasMany
    {
        return $this->hasMany(AvailabilityRule::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function apiCredentials(): HasMany
    {
        return $this->hasMany(ApiCredential::class);
    }
}
