<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventTypeResource;
use App\Models\EventType;
use App\Services\BookingCreator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventTypeController extends Controller
{
    public function __construct(private BookingCreator $bookingCreator) {}

    /**
     * The active event types belonging to the credential's account.
     *
     * @return AnonymousResourceCollection<int, EventTypeResource>
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return EventTypeResource::collection(
            $request->user()->eventTypes()->where('is_active', true)->oldest('id')->get(),
        );
    }

    public function show(Request $request, string $slug): EventTypeResource
    {
        return new EventTypeResource($this->eventTypeFor($request, $slug));
    }

    /**
     * Every free slot for an event type, in UTC. `days` trims the window; it can
     * never exceed the window the hosted booking page itself offers.
     */
    public function slots(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:'.BookingCreator::BOOKING_WINDOW_DAYS],
            'timezone' => ['nullable', 'string', 'timezone'],
        ]);

        $eventType = $this->eventTypeFor($request, $slug);
        $timezone = $validated['timezone'] ?? $eventType->user->timezone;

        $slots = $this->bookingCreator->slotsFor(
            $eventType,
            (int) ($validated['days'] ?? BookingCreator::BOOKING_WINDOW_DAYS),
        );

        return response()->json([
            'data' => array_map(fn (CarbonImmutable $slot): array => [
                'start_at' => $slot->toIso8601String(),
                'end_at' => $slot->addMinutes($eventType->duration_minutes)->toIso8601String(),
                'local_date' => $slot->setTimezone($timezone)->toDateString(),
                'local_time' => $slot->setTimezone($timezone)->format('H:i'),
            ], $slots),
            'meta' => [
                'event_type' => $eventType->slug,
                'duration_minutes' => $eventType->duration_minutes,
                'timezone' => $timezone,
                'count' => count($slots),
            ],
        ]);
    }

    /**
     * Only the credential's own event types are reachable, so one account's key
     * can never read another's.
     */
    private function eventTypeFor(Request $request, string $slug): EventType
    {
        $eventType = $request->user()->eventTypes()->where('slug', $slug)->first();

        abort_if($eventType === null, 404, 'No event type with that slug.');

        return $eventType;
    }
}
