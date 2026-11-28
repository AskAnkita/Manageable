<?php

namespace Tests\Feature;

use App\Models\AvailabilityRule;
use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlotGeneratorTest extends TestCase
{
    use RefreshDatabase;

    /** Monday, 2 November 2026 in UTC. */
    private CarbonImmutable $monday;

    protected function setUp(): void
    {
        parent::setUp();

        $this->monday = CarbonImmutable::parse('2026-11-02 00:00:00', 'UTC');
    }

    public function test_slots_follow_availability_rules_in_the_users_timezone(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Kolkata']);
        $eventType = EventType::factory()->for($user)->create(['duration_minutes' => 30, 'buffer_minutes' => 0]);
        AvailabilityRule::factory()->for($user)->onDay(1)->create([
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);

        $slots = app(SlotGenerator::class)->generate($eventType, $this->monday, days: 1);

        // 09:00 to 11:00 IST is 03:30 to 05:30 UTC.
        $this->assertSame(
            ['2026-11-02 03:30', '2026-11-02 04:00', '2026-11-02 04:30', '2026-11-02 05:00'],
            $this->formatted($slots),
        );
    }

    public function test_slots_overlapping_a_booking_are_removed_including_the_buffer(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $eventType = EventType::factory()->for($user)->create(['duration_minutes' => 30, 'buffer_minutes' => 10]);
        AvailabilityRule::factory()->for($user)->onDay(1)->create([
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);
        Booking::factory()->for($eventType)->startingAt(CarbonImmutable::parse('2026-11-02 09:30:00', 'UTC'))->create([
            'user_id' => $user->id,
        ]);

        $slots = app(SlotGenerator::class)->generate($eventType, $this->monday, days: 1);

        // The booking blocks 09:20 to 10:10 with a 10 minute buffer, so only 10:30 remains.
        $this->assertSame(['2026-11-02 10:30'], $this->formatted($slots));
    }

    public function test_cancelled_bookings_do_not_block_a_slot(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $eventType = EventType::factory()->for($user)->create(['duration_minutes' => 30, 'buffer_minutes' => 0]);
        AvailabilityRule::factory()->for($user)->onDay(1)->create([
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);
        Booking::factory()->for($eventType)->cancelled()->startingAt(CarbonImmutable::parse('2026-11-02 09:00:00', 'UTC'))->create([
            'user_id' => $user->id,
        ]);

        $slots = app(SlotGenerator::class)->generate($eventType, $this->monday, days: 1);

        $this->assertSame(['2026-11-02 09:00', '2026-11-02 09:30'], $this->formatted($slots));
    }

    public function test_slots_in_the_past_are_not_offered(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $eventType = EventType::factory()->for($user)->create(['duration_minutes' => 30, 'buffer_minutes' => 0]);
        AvailabilityRule::factory()->for($user)->onDay(1)->create([
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);

        $slots = app(SlotGenerator::class)->generate(
            $eventType,
            CarbonImmutable::parse('2026-11-02 09:45:00', 'UTC'),
            days: 1,
        );

        $this->assertSame(['2026-11-02 10:00', '2026-11-02 10:30'], $this->formatted($slots));
    }

    public function test_an_inactive_event_type_offers_no_slots(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $eventType = EventType::factory()->for($user)->inactive()->create();
        AvailabilityRule::factory()->for($user)->onDay(1)->create([
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);

        $this->assertSame([], app(SlotGenerator::class)->generate($eventType, $this->monday, days: 1));
    }

    /**
     * @param  list<CarbonImmutable>  $slots
     * @return list<string>
     */
    private function formatted(array $slots): array
    {
        return array_map(fn (CarbonImmutable $slot): string => $slot->format('Y-m-d H:i'), $slots);
    }
}
