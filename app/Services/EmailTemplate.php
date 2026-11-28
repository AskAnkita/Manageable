<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Turns an owner's saved email template into everything the confirmation email's
 * view needs: literal colours, literal radii, a typeface stack, their own words
 * with the placeholders filled in, and the links.
 *
 * The real mail and the editor's preview both render through here, so what the
 * owner sees in the editor is what the guest receives. Nothing in the view
 * decides anything.
 */
class EmailTemplate
{
    /**
     * The placeholders an owner may write in the subject and body, and what each
     * one is called in the editor's legend.
     *
     * @return array<string, string>
     */
    public static function tokens(): array
    {
        return [
            'name' => "the guest's name",
            'email' => "the guest's email",
            'event' => 'the event type, such as Intro call',
            'host' => 'your name',
            'business' => 'your business name',
            'date' => 'the date of the booking',
            'time' => 'the start time, in the guest\'s timezone',
            'duration' => 'how long the booking is',
            'timezone' => "the guest's timezone",
        ];
    }

    /**
     * @return array{colours: array<string, string>, accent_ink: string, radius: array{card: int, control: int}, font: string, subject: string, heading: string, intro: string, footer: string, show: array<string, bool>, logo_url: ?string, business: string, rows: list<array{label: string, value: string, hint: ?string}>, calendar_url: string, manage_url: string, app_name: string, app_url: string}
     */
    public function data(Booking $booking): array
    {
        $host = $booking->user;
        $theme = $host->email_theme;
        $colours = $theme['colours'];

        return [
            'colours' => $colours,
            'accent_ink' => User::isDarkColour($colours['accent']) ? '#ffffff' : '#1a1a1a',
            'radius' => $theme['corners']->pixels(),
            'font' => $theme['font']->stack(),
            'subject' => $this->subjectFor($booking),
            'heading' => $this->fill($theme['heading'], $booking),
            'intro' => $this->fill($theme['intro'], $booking),
            'footer' => $this->fill($theme['footer'], $booking),
            'show' => [
                // Only a plan that may replace the mark can show its own logo;
                // the wordmark stands in on every other plan.
                'logo' => $theme['logo'] && $host->canUploadLogo() && $host->logo_url !== null,
                'details' => $theme['details'],
                'calendar_button' => $theme['calendar_button'],
                'cancel_link' => $theme['cancel_link'],
                'badge' => $theme['badge'],
            ],
            'logo_url' => $host->logo_url,
            'business' => $host->display_name,
            'rows' => $this->rows($booking),
            'calendar_url' => $this->calendarUrl($booking),
            'manage_url' => route('booking.confirmed', $booking),
            'app_name' => (string) config('app.name'),
            'app_url' => route('home'),
        ];
    }

    /**
     * The subject line as sent, with its placeholders filled in.
     */
    public function subjectFor(Booking $booking): string
    {
        return $this->fill($booking->user->email_theme['subject'], $booking);
    }

    /**
     * A booking that is never saved, for the editor's preview and its test send.
     * An owner with no event type yet still gets a representative email.
     */
    public function sampleBooking(User $user): Booking
    {
        $eventType = $user->eventTypes()->oldest('id')->first()
            ?? EventType::make(['name' => 'Intro call', 'slug' => 'intro-call', 'duration_minutes' => 30]);

        $startAt = CarbonImmutable::now($user->timezone)->addDays(2)->setTime(10, 0)->utc();

        $booking = Booking::make([
            'customer_name' => 'Jamie Chen',
            'customer_email' => 'jamie@example.com',
            'customer_timezone' => $user->timezone,
            'start_at' => $startAt,
            'end_at' => $startAt->addMinutes($eventType->duration_minutes),
            'status' => 'confirmed',
            'cancel_token' => 'sample-booking',
        ]);

        $booking->setRelation('eventType', $eventType);
        $booking->setRelation('user', $user);

        return $booking;
    }

    /**
     * Replace `{{ token }}` with the booking's own values. Whitespace inside the
     * braces is ignored, and anything that is not a known token is left as the
     * owner typed it rather than silently disappearing.
     */
    private function fill(string $words, Booking $booking): string
    {
        $values = $this->tokenValues($booking);

        return (string) preg_replace_callback(
            '/\{\{\s*([a-z_]+)\s*\}\}/i',
            fn (array $matches): string => $values[Str::lower($matches[1])] ?? $matches[0],
            $words,
        );
    }

    /**
     * @return array<string, string>
     */
    private function tokenValues(Booking $booking): array
    {
        $local = $booking->start_at->setTimezone($booking->customer_timezone);

        return [
            'name' => (string) $booking->customer_name,
            'email' => (string) $booking->customer_email,
            'event' => (string) $booking->eventType->name,
            'host' => (string) $booking->user->name,
            'business' => (string) $booking->user->display_name,
            'date' => $local->format('l, j F Y'),
            'time' => $local->format('g:i A'),
            'duration' => $booking->eventType->duration_minutes.' minutes',
            'timezone' => str_replace('_', ' ', (string) $booking->customer_timezone),
        ];
    }

    /**
     * The details table. Values are plain text; the view escapes them.
     *
     * @return list<array{label: string, value: string, hint: string}>
     */
    private function rows(Booking $booking): array
    {
        $local = $booking->start_at->setTimezone($booking->customer_timezone);

        return [
            [
                'label' => 'When',
                'value' => $local->format('l, j F Y').' at '.$local->format('g:i A'),
                'hint' => $booking->eventType->duration_minutes.' minutes · '
                    .str_replace('_', ' ', (string) $booking->customer_timezone),
            ],
            [
                'label' => 'With',
                'value' => (string) $booking->user->display_name,
                'hint' => (string) $booking->user->booking_notification_email,
            ],
            [
                'label' => 'Booked for',
                'value' => (string) $booking->customer_name,
                'hint' => (string) $booking->customer_email,
            ],
        ];
    }

    /**
     * A Google Calendar "add to calendar" link, built from the booking itself so
     * the email needs no attachment and the app needs no extra dependency.
     */
    private function calendarUrl(Booking $booking): string
    {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $booking->eventType->name.' with '.$booking->user->display_name,
            'dates' => $booking->start_at->utc()->format('Ymd\THis\Z')
                .'/'.$booking->end_at->utc()->format('Ymd\THis\Z'),
            'details' => 'Booked through '.config('app.name').'.',
        ]);
    }
}
