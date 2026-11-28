<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The owner's overview: how the week looks, what is next, and anything still
     * unfinished in their setup. Every query is scoped to their own account.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $timezone = $user->timezone;
        $now = CarbonImmutable::now($timezone);

        return view('dashboard.index', [
            'timezone' => $timezone,
            'stats' => $this->stats($request, $now),
            'nextBooking' => $user->bookings()->upcoming()->oldest('start_at')->with('eventType')->first(),
            'upcoming' => $user->bookings()->upcoming()->oldest('start_at')->with('eventType')->limit(5)->get(),
            'recent' => $user->bookings()->past()->latest('start_at')->with('eventType')->limit(5)->get(),
            'weekdayLoad' => $this->weekdayLoad($request, $now),
            'setupSteps' => $this->setupSteps($request, $user->eventTypes()->exists()),
        ]);
    }

    /**
     * Headline numbers for the tile row.
     *
     * @return array{upcoming: int, thisWeek: int, thisMonth: int, hoursBooked: float, cancellationRate: int}
     */
    private function stats(Request $request, CarbonImmutable $now): array
    {
        $user = $request->user();
        $monthStart = $now->startOfMonth()->utc();
        $monthEnd = $now->endOfMonth()->utc();

        $confirmedThisMonth = $user->bookings()->confirmed()
            ->whereBetween('start_at', [$monthStart, $monthEnd])->count();

        $cancelledThisMonth = $user->bookings()->cancelled()
            ->whereBetween('start_at', [$monthStart, $monthEnd])->count();

        $bookedMinutes = $user->bookings()->confirmed()
            ->whereBetween('start_at', [$monthStart, $monthEnd])
            ->get()
            ->sum(fn (Booking $booking): int => $booking->start_at->diffInMinutes($booking->end_at));

        $total = $confirmedThisMonth + $cancelledThisMonth;

        return [
            'upcoming' => $user->bookings()->upcoming()->count(),
            'thisWeek' => $user->bookings()->confirmed()->whereBetween('start_at', [
                $now->startOfWeek()->utc(),
                $now->endOfWeek()->utc(),
            ])->count(),
            'thisMonth' => $confirmedThisMonth,
            'hoursBooked' => round($bookedMinutes / 60, 1),
            'cancellationRate' => $total > 0 ? (int) round($cancelledThisMonth / $total * 100) : 0,
        ];
    }

    /**
     * Confirmed bookings per weekday over the last 30 days, for the small bar chart.
     *
     * @return Collection<string, int>
     */
    private function weekdayLoad(Request $request, CarbonImmutable $now): Collection
    {
        $bookings = $request->user()->bookings()->confirmed()
            ->where('start_at', '>=', $now->subDays(30)->utc())
            ->where('start_at', '<=', $now->utc())
            ->get();

        $counts = collect(['Mon' => 0, 'Tue' => 0, 'Wed' => 0, 'Thu' => 0, 'Fri' => 0, 'Sat' => 0, 'Sun' => 0]);

        foreach ($bookings as $booking) {
            $day = $booking->start_at->setTimezone($now->timezone)->format('D');
            $counts[$day] = $counts->get($day, 0) + 1;
        }

        return $counts;
    }

    /**
     * What is still missing before the account can actually take a booking.
     *
     * @return list<array{label: string, done: bool, href: ?string, cta: string}>
     */
    private function setupSteps(Request $request, bool $hasEventType): array
    {
        $user = $request->user();

        return [
            [
                'label' => 'Add an event type',
                'done' => $hasEventType,
                'href' => route('event-types.create'),
                'cta' => 'Add one',
            ],
            [
                'label' => 'Set your working hours',
                'done' => $user->availabilityRules()->exists(),
                'href' => route('settings.edit').'#availability',
                'cta' => 'Set hours',
            ],
            [
                'label' => 'Name your business',
                'done' => filled($user->business_name),
                'href' => route('settings.edit'),
                'cta' => 'Add name',
            ],
            [
                'label' => 'Connect Google Calendar',
                'done' => $user->googleAccount()->exists(),
                'href' => null,
                'cta' => 'Coming soon',
            ],
        ];
    }
}
