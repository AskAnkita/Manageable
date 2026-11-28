<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingCreator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookingController extends Controller
{
    private const PER_PAGE = 25;

    public function __construct(private BookingCreator $bookingCreator) {}

    /**
     * Bookings on the credential's account, newest first.
     *
     * @return AnonymousResourceCollection<int, BookingResource>
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:confirmed,cancelled'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $bookings = $request->user()->bookings()
            ->with('eventType')
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($validated['from'] ?? null, fn ($query, $from) => $query->where('start_at', '>=', $from))
            ->when($validated['to'] ?? null, fn ($query, $to) => $query->where('start_at', '<=', $to))
            ->latest('start_at')
            ->paginate((int) ($validated['per_page'] ?? self::PER_PAGE));

        return BookingResource::collection($bookings);
    }

    public function show(Request $request, int $booking): BookingResource
    {
        return new BookingResource($this->bookingFor($request, $booking));
    }

    /**
     * Book one of the slots returned by the slots endpoint.
     *
     * Answers 422 when the start is not an offered slot and 409 when it was taken
     * between the slot list being read and this request arriving.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'event_type' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'start_at' => ['required', 'string'],
            'timezone' => ['nullable', 'string', 'timezone'],
        ]);

        $eventType = $request->user()->eventTypes()
            ->where('slug', $validated['event_type'])
            ->where('is_active', true)
            ->first();

        abort_if($eventType === null, 404, 'No active event type with that slug.');

        try {
            $booking = $this->bookingCreator->create($eventType, [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'start' => $validated['start_at'],
                'timezone' => $validated['timezone'] ?? null,
            ]);
        } catch (SlotUnavailableException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => ['start_at' => [$exception->getMessage()]],
            ], 409);
        }

        return (new BookingResource($booking->load('eventType')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Cancel a booking, freeing its slot for someone else.
     */
    public function destroy(Request $request, int $booking): BookingResource
    {
        $found = $this->bookingFor($request, $booking);

        $found->update(['status' => 'cancelled']);

        return new BookingResource($found->load('eventType'));
    }

    /**
     * Only the credential's own bookings are reachable.
     */
    private function bookingFor(Request $request, int $id): Booking
    {
        $booking = $request->user()->bookings()->with('eventType')->find($id);

        abort_if($booking === null, 404, 'No booking with that id on this account.');

        return $booking;
    }
}
