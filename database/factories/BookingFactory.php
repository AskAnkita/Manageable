<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\EventType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $eventType = EventType::factory();
        $startAt = now()->addDay()->startOfHour();

        return [
            'event_type_id' => $eventType,
            'user_id' => fn (array $attributes) => EventType::find($attributes['event_type_id'])->user_id,
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_timezone' => 'UTC',
            'start_at' => $startAt,
            'end_at' => $startAt->copy()->addMinutes(30),
            'status' => 'confirmed',
            'reminder_at' => $startAt->copy()->subDay(),
            'cancel_token' => Str::random(64),
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    public function startingAt(\DateTimeInterface $startAt, int $durationMinutes = 30): static
    {
        return $this->state(fn (array $attributes) => [
            'start_at' => $startAt,
            'end_at' => (clone $startAt)->modify("+{$durationMinutes} minutes"),
        ]);
    }
}
