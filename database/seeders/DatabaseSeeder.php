<?php

namespace Database\Seeders;

use App\Models\AvailabilityRule;
use App\Models\EventType;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a default account that is ready to accept bookings.
     *
     * Credentials: test@example.com / password
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'timezone' => 'Asia/Kolkata',
            ],
        );

        $user->forceFill(['email_verified_at' => now()])->save();

        /** @var array<int, array{name: string, slug: string, duration_minutes: int, buffer_minutes: int}> $eventTypes */
        $eventTypes = [
            ['name' => 'Intro Call', 'slug' => 'intro-call', 'duration_minutes' => 30, 'buffer_minutes' => 0],
            ['name' => 'Deep Dive', 'slug' => 'deep-dive', 'duration_minutes' => 60, 'buffer_minutes' => 15],
        ];

        foreach ($eventTypes as $eventType) {
            EventType::updateOrCreate(
                ['user_id' => $user->id, 'slug' => $eventType['slug']],
                [...$eventType, 'is_active' => true],
            );
        }

        foreach (range(1, 5) as $dayOfWeek) {
            AvailabilityRule::updateOrCreate(
                ['user_id' => $user->id, 'day_of_week' => $dayOfWeek],
                ['start_time' => '09:00:00', 'end_time' => '17:00:00'],
            );
        }
    }
}
