<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * The lists the account owner can switch between on their bookings page.
     */
    private const FILTERS = ['upcoming', 'past', 'cancelled'];

    private const PER_PAGE = 15;

    /**
     * List the signed-in owner's own bookings. Only their bookings are ever
     * queried, so there is nothing here another account could reach.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $this->filter($request);

        return view('bookings.index', [
            'filter' => $filter,
            'bookings' => $this->bookingsFor($request, $filter),
            'counts' => [
                'upcoming' => $user->bookings()->upcoming()->count(),
                'past' => $user->bookings()->past()->count(),
                'cancelled' => $user->bookings()->cancelled()->count(),
            ],
            'nextBooking' => $user->bookings()->upcoming()->oldest('start_at')->with('eventType')->first(),
            'timezone' => $user->timezone,
        ]);
    }

    /**
     * Upcoming bookings read soonest first; the other lists read most recent first.
     *
     * @return LengthAwarePaginator<int, Booking>
     */
    private function bookingsFor(Request $request, string $filter): LengthAwarePaginator
    {
        $bookings = $request->user()->bookings()->with('eventType');

        $filtered = match ($filter) {
            'past' => $bookings->past()->latest('start_at'),
            'cancelled' => $bookings->cancelled()->latest('start_at'),
            default => $bookings->upcoming()->oldest('start_at'),
        };

        return $filtered->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Fall back to the upcoming list for a missing or unrecognised filter.
     */
    private function filter(Request $request): string
    {
        $filter = $request->query('filter');

        return is_string($filter) && in_array($filter, self::FILTERS, true)
            ? $filter
            : 'upcoming';
    }
}
