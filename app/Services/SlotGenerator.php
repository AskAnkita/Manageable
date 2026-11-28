<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;

class SlotGenerator
{
    /**
     * Return the UTC start time of every free slot for an event type within the given number of days.
     *
     * A slot is free when it fits inside one of the owner's availability rules for that local day,
     * starts at or after $from, and does not overlap a confirmed booking once the event type's
     * buffer is added on both sides of that booking.
     *
     * @return list<CarbonImmutable>
     */
    public function generate(EventType $eventType, CarbonImmutable $from, int $days = 14): array
    {
        if (! $eventType->is_active) {
            return [];
        }

        $user = $eventType->user;
        $durationMinutes = $eventType->duration_minutes;
        $bufferMinutes = $eventType->buffer_minutes;
        $windowEnd = $from->addDays($days);
        $busyIntervals = $this->busyIntervals($user, $from, $windowEnd, $bufferMinutes);

        $slots = [];

        // Start one local day early so rules near the UTC boundary are not missed.
        $localDay = $from->setTimezone($user->timezone)->startOfDay();

        foreach (range(0, $days) as $dayOffset) {
            $day = $localDay->addDays($dayOffset);

            foreach ($user->availabilityRules as $rule) {
                if ($rule->day_of_week !== $day->dayOfWeek) {
                    continue;
                }

                $ruleStart = $day->setTimeFromTimeString($rule->start_time);
                $ruleEnd = $day->setTimeFromTimeString($rule->end_time);

                if ($ruleEnd->lessThanOrEqualTo($ruleStart)) {
                    continue;
                }

                for (
                    $slotStart = $ruleStart;
                    $slotStart->addMinutes($durationMinutes)->lessThanOrEqualTo($ruleEnd);
                    $slotStart = $slotStart->addMinutes($durationMinutes)
                ) {
                    $slotEnd = $slotStart->addMinutes($durationMinutes);

                    if ($slotStart->lessThan($from) || $slotStart->greaterThanOrEqualTo($windowEnd)) {
                        continue;
                    }

                    if ($this->overlapsBusy($slotStart, $slotEnd, $busyIntervals)) {
                        continue;
                    }

                    $slots[$slotStart->getTimestamp()] = $slotStart->utc();
                }
            }
        }

        ksort($slots);

        return array_values($slots);
    }

    /**
     * Confirmed bookings near the window, each padded by the buffer on both sides.
     *
     * @return list<array{CarbonImmutable, CarbonImmutable}>
     */
    private function busyIntervals(User $user, CarbonImmutable $from, CarbonImmutable $windowEnd, int $bufferMinutes): array
    {
        return $user->bookings()
            ->where('status', 'confirmed')
            ->where('start_at', '<', $windowEnd->addMinutes($bufferMinutes))
            ->where('end_at', '>', $from->subMinutes($bufferMinutes))
            ->get()
            ->map(fn (Booking $booking): array => [
                CarbonImmutable::instance($booking->start_at)->subMinutes($bufferMinutes),
                CarbonImmutable::instance($booking->end_at)->addMinutes($bufferMinutes),
            ])
            ->all();
    }

    /**
     * @param  list<array{CarbonImmutable, CarbonImmutable}>  $busyIntervals
     */
    private function overlapsBusy(CarbonImmutable $slotStart, CarbonImmutable $slotEnd, array $busyIntervals): bool
    {
        foreach ($busyIntervals as [$busyStart, $busyEnd]) {
            if ($slotStart->lessThan($busyEnd) && $slotEnd->greaterThan($busyStart)) {
                return true;
            }
        }

        return false;
    }
}
