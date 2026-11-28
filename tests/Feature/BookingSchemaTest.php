<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\EventType;
use App\Models\GoogleAccount;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_five_core_tables_exist(): void
    {
        foreach (['users', 'google_accounts', 'event_types', 'availability_rules', 'bookings'] as $table) {
            $this->assertTrue(
                \Schema::hasTable($table),
                "Expected the [{$table}] table to exist.",
            );
        }
    }

    public function test_a_second_confirmed_booking_cannot_take_the_same_slot(): void
    {
        $eventType = EventType::factory()->create();
        $startAt = now()->addDay()->startOfHour();

        Booking::factory()->for($eventType)->startingAt($startAt)->create([
            'user_id' => $eventType->user_id,
        ]);

        $this->expectException(QueryException::class);

        Booking::factory()->for($eventType)->startingAt($startAt)->create([
            'user_id' => $eventType->user_id,
        ]);
    }

    public function test_cancelling_a_booking_frees_the_slot(): void
    {
        $eventType = EventType::factory()->create();
        $startAt = now()->addDay()->startOfHour();

        $first = Booking::factory()->for($eventType)->startingAt($startAt)->create([
            'user_id' => $eventType->user_id,
        ]);

        $first->update(['status' => 'cancelled']);

        $second = Booking::factory()->for($eventType)->startingAt($startAt)->create([
            'user_id' => $eventType->user_id,
        ]);

        $this->assertDatabaseCount('bookings', 2);
        $this->assertSame('confirmed', $second->status);
    }

    public function test_two_users_can_be_booked_for_the_same_moment(): void
    {
        $startAt = now()->addDay()->startOfHour();

        foreach (User::factory()->count(2)->create() as $user) {
            $eventType = EventType::factory()->for($user)->create();

            Booking::factory()->for($eventType)->startingAt($startAt)->create([
                'user_id' => $user->id,
            ]);
        }

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_google_tokens_are_encrypted_at_rest(): void
    {
        $account = GoogleAccount::factory()->create([
            'access_token' => 'plain-access-token',
        ]);

        $stored = \DB::table('google_accounts')->where('id', $account->id)->value('access_token');

        $this->assertNotSame('plain-access-token', $stored);
        $this->assertSame('plain-access-token', $account->fresh()->access_token);
    }
}
