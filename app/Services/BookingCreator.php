<?php

namespace App\Services;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\EventType;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

/**
 * Creates bookings for both the hosted booking page and the public API, so the
 * two can never drift on which slots are real or how a double booking is handled.
 */
class BookingCreator
{
    /**
     * How far ahead slots are offered.
     */
    public const BOOKING_WINDOW_DAYS = 60;

    public function __construct(private SlotGenerator $slotGenerator) {}

    /**
     * Book an offered slot.
     *
     * @param  array{name: string, email: string, start: string, timezone?: ?string}  $details
     *
     * @throws SlotUnavailableException when the start is not an offered slot, or is taken.
     */
    public function create(EventType $eventType, array $details): Booking
    {
        $startAt = $this->matchingSlot($eventType, $details['start']);

        if ($startAt === null) {
            throw SlotUnavailableException::notOffered();
        }

        try {
            return Booking::create([
                'event_type_id' => $eventType->id,
                'user_id' => $eventType->user_id,
                'customer_name' => $details['name'],
                'customer_email' => $details['email'],
                'customer_timezone' => $this->normalizeTimezone(
                    $details['timezone'] ?? null,
                    $eventType->user->timezone,
                ),
                'start_at' => $startAt,
                'end_at' => $startAt->addMinutes($eventType->duration_minutes),
                'status' => 'confirmed',
                'reminder_at' => $startAt->subDay(),
                'cancel_token' => Str::random(64),
            ]);
        } catch (QueryException $exception) {
            // SQLSTATE 23000 is the integrity violation raised by the double-booking unique index.
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            throw SlotUnavailableException::justTaken();
        }
    }

    /**
     * Every free slot for an event type, in UTC.
     *
     * @return list<CarbonImmutable>
     */
    public function slotsFor(EventType $eventType, int $days = self::BOOKING_WINDOW_DAYS): array
    {
        return $this->slotGenerator->generate($eventType, CarbonImmutable::now('UTC'), $days);
    }

    /**
     * Return the offered slot matching the requested start, so only real slots can be booked.
     */
    public function matchingSlot(EventType $eventType, mixed $start): ?CarbonImmutable
    {
        if (! is_string($start)) {
            return null;
        }

        return $this->matchWithin($this->slotsFor($eventType), $start);
    }

    /**
     * @param  list<CarbonImmutable>  $slots
     */
    public function matchWithin(array $slots, mixed $start): ?CarbonImmutable
    {
        if (! is_string($start)) {
            return null;
        }

        $requested = $this->parse($start);

        foreach ($slots as $slot) {
            if ($slot->toIso8601String() === $start
                || ($requested !== null && $slot->equalTo($requested))) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * Accept any parseable ISO 8601 start, so API callers are not forced to match
     * the exact string formatting the hosted page emits.
     */
    private function parse(string $start): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($start)->utc();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve a timezone reported by a browser or API caller, falling back to the host's own.
     *
     * ALL_WITH_BC is used so that aliases some browsers still report, such as
     * Asia/Calcutta for Asia/Kolkata, are accepted rather than discarded.
     */
    public function normalizeTimezone(?string $timezone, string $fallback): string
    {
        return $timezone !== null && in_array($timezone, timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)
            ? $timezone
            : $fallback;
    }
}
