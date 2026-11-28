<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Times are always returned in UTC ISO 8601, with the guest's timezone alongside,
 * so a calling site can render them wherever it likes without guessing.
 *
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'event_type' => [
                'id' => $this->event_type_id,
                'slug' => $this->whenLoaded('eventType', fn (): string => $this->eventType->slug),
                'name' => $this->whenLoaded('eventType', fn (): string => $this->eventType->name),
            ],
            'customer' => [
                'name' => $this->customer_name,
                'email' => $this->customer_email,
                'timezone' => $this->customer_timezone,
            ],
            'start_at' => $this->start_at->utc()->toIso8601String(),
            'end_at' => $this->end_at->utc()->toIso8601String(),
            'meet_link' => $this->meet_link,
            'cancel_url' => route('booking.confirmed', $this->cancel_token),
            'created_at' => $this->created_at?->utc()->toIso8601String(),
        ];
    }
}
