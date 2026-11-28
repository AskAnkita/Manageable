<?php

namespace App\Http\Controllers;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use App\Services\BookingCreator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    private const BOOKING_WINDOW_DAYS = BookingCreator::BOOKING_WINDOW_DAYS;

    public function __construct(private BookingCreator $bookingCreator) {}

    /**
     * Show the booking page, or just the booking panel when a marketing page is
     * loading it into its overlay.
     */
    public function show(Request $request, User $user, EventType $eventType): View
    {
        $customerTimezone = $this->customerTimezone($request, $user);
        $slots = $this->bookingCreator->slotsFor($eventType);

        // The owner previewing their own page with no hours set would otherwise be
        // judging their theme against an empty card, so show them sample times.
        if ($slots === [] && $this->isOwnPreview($request, $user)) {
            $slots = $this->sampleSlots($eventType, $user->timezone);
        }

        $slotsByDay = $this->groupByLocalDay($slots, $customerTimezone);

        // A failed booking returns here without the query string, so fall back to the flashed start.
        $selectedStart = $this->bookingCreator->matchWithin($slots, $request->query('start') ?? $request->old('start'));

        $data = [
            'user' => $user,
            'eventType' => $eventType,
            'customerTimezone' => $customerTimezone,
            'slotsByDay' => $slotsByDay,
            'selectedStart' => $selectedStart,
            'selectedDate' => $selectedStart?->setTimezone($customerTimezone)->toDateString()
                ?? $slotsByDay->keys()->first(),
            'calendarMonths' => $this->calendarMonths($slotsByDay, $customerTimezone),
            // The branding editor previews the tint before it is saved.
            'tintsDates' => $this->isOwnPreview($request, $user) && $request->has('tint_dates')
                ? $request->boolean('tint_dates')
                : $user->booking_theme['tint_dates'],
        ];

        return $request->boolean('fragment')
            ? view('booking.partials.panel', $data)
            : view('booking.show', $data);
    }

    /**
     * Whether this is the owner looking at their own page inside the branding
     * editor. Sample times are never shown to a guest.
     */
    private function isOwnPreview(Request $request, User $user): bool
    {
        return $request->boolean('preview') && $request->user()?->is($user) === true;
    }

    /**
     * A plausible fortnight of weekday times, generated for the preview alone and
     * never bookable: the booking itself is checked against the real hours.
     *
     * @return array<int, CarbonImmutable>
     */
    private function sampleSlots(EventType $eventType, string $timezone): array
    {
        $step = max(15, $eventType->duration_minutes);
        $slots = [];

        for ($day = 1; $day <= self::BOOKING_WINDOW_DAYS; $day++) {
            $date = CarbonImmutable::now($timezone)->addDays($day)->startOfDay();

            if ($date->isWeekend()) {
                continue;
            }

            for ($start = $date->setTime(9, 0); $start->hour < 17; $start = $start->addMinutes($step)) {
                $slots[] = $start;
            }
        }

        return $slots;
    }

    /**
     * Confirm a booking, answering the in-page dialog with JSON and a plain form post with a redirect.
     */
    public function store(Request $request, User $user, EventType $eventType): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'start' => ['required', 'string'],
            'tz' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $booking = $this->bookingCreator->create($eventType, [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'start' => $validated['start'],
                'timezone' => $validated['tz'] ?? null,
            ]);
        } catch (SlotUnavailableException $exception) {
            throw ValidationException::withMessages(['start' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'when' => $booking->start_at
                    ->setTimezone($booking->customer_timezone)
                    ->format('l, j F Y \a\t g:i A'),
                'email' => $booking->customer_email,
                'url' => route('booking.confirmed', $booking),
            ]);
        }

        return redirect()->route('booking.confirmed', $booking);
    }

    public function confirmed(Booking $booking): View
    {
        return view('booking.confirmed', [
            'booking' => $booking->load('eventType', 'user'),
        ]);
    }

    private function customerTimezone(Request $request, User $user): string
    {
        $timezone = $request->query('tz');

        return $this->bookingCreator->normalizeTimezone(is_string($timezone) ? $timezone : null, $user->timezone);
    }

    /**
     * Build one month grid per calendar month the booking window touches, so the
     * visitor can page through months instead of scrolling a wall of times.
     *
     * @param  Collection<string, Collection<int, CarbonImmutable>>  $slotsByDay
     * @return list<array{key: string, label: string, weeks: list<list<array{date: string, day: int, isCurrentMonth: bool, isAvailable: bool}>>}>
     */
    private function calendarMonths(Collection $slotsByDay, string $timezone): array
    {
        // With nothing open there is no calendar to show, only the empty state.
        if ($slotsByDay->isEmpty()) {
            return [];
        }

        $firstMonth = CarbonImmutable::now($timezone)->startOfMonth();
        $lastDate = $slotsByDay->keys()->last();
        $lastMonth = is_string($lastDate)
            ? CarbonImmutable::parse($lastDate, $timezone)->startOfMonth()
            : $firstMonth;

        $months = [];

        for ($month = $firstMonth; $month->lessThanOrEqualTo($lastMonth); $month = $month->addMonth()) {
            $months[] = [
                'key' => $month->format('Y-m'),
                'label' => $month->format('F Y'),
                'weeks' => $this->monthWeeks($month, $slotsByDay),
            ];
        }

        return $months;
    }

    /**
     * @param  Collection<string, Collection<int, CarbonImmutable>>  $slotsByDay
     * @return list<list<array{date: string, day: int, isCurrentMonth: bool, isAvailable: bool}>>
     */
    private function monthWeeks(CarbonImmutable $month, Collection $slotsByDay): array
    {
        $weeks = [];
        $day = $month->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);

        while ($day->lessThanOrEqualTo($gridEnd)) {
            $week = [];

            foreach (range(0, 6) as $ignored) {
                $week[] = [
                    'date' => $day->toDateString(),
                    'day' => $day->day,
                    'isCurrentMonth' => $day->month === $month->month,
                    'isAvailable' => $slotsByDay->has($day->toDateString()),
                ];

                $day = $day->addDay();
            }

            $weeks[] = $week;
        }

        return $weeks;
    }

    /**
     * @param  list<CarbonImmutable>  $slots
     * @return Collection<string, Collection<int, CarbonImmutable>>
     */
    private function groupByLocalDay(array $slots, string $timezone): Collection
    {
        return collect($slots)->groupBy(
            fn (CarbonImmutable $slot): string => $slot->setTimezone($timezone)->toDateString(),
        );
    }
}
