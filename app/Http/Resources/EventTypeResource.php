<?php

namespace App\Http\Resources;

use App\Models\EventType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EventType
 */
class EventTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'duration_minutes' => $this->duration_minutes,
            'buffer_minutes' => $this->buffer_minutes,
            'is_active' => $this->is_active,
            'booking_url' => route('booking.show', [
                'user' => $this->user_id,
                'eventType' => $this->slug,
            ]),
        ];
    }
}
