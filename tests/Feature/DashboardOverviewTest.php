<?php

namespace Tests\Feature;

use App\Models\AvailabilityRule;
use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private EventType $eventType;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-11-11 09:00:00');

        $this->owner = User::factory()->create([
            'name' => 'Anki Gupta',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->eventType = EventType::factory()->for($this->owner)->create([
            'name' => 'Intro Call',
            'duration_minutes' => 30,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_signing_in_lands_on_the_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'password-is-long-enough']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password-is-long-enough',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_the_tiles_count_upcoming_and_monthly_bookings(): void
    {
        $this->bookingAt('2026-11-20 09:00:00');
        $this->bookingAt('2026-11-21 09:00:00');
        $this->bookingAt('2026-11-02 09:00:00');
        $this->bookingAt('2026-11-03 09:00:00', ['status' => 'cancelled']);

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['upcoming'] === 2
                && $stats['thisMonth'] === 3
                && $stats['cancellationRate'] === 25);
    }

    public function test_hours_booked_adds_up_the_months_meeting_time(): void
    {
        $this->bookingAt('2026-11-20 09:00:00');
        $this->bookingAt('2026-11-21 09:00:00');

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['hoursBooked'] === 1.0);
    }

    public function test_the_next_booking_is_highlighted(): void
    {
        $this->bookingAt('2026-11-25 09:00:00', ['customer_name' => 'Later Customer']);
        $this->bookingAt('2026-11-20 09:00:00', ['customer_name' => 'Soonest Customer']);

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeTextInOrder(['Next up', 'Intro Call with Soonest Customer']);
    }

    public function test_the_setup_checklist_reports_what_is_still_missing(): void
    {
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Set your working hours')
            ->assertSeeText('Name your business');
    }

    public function test_the_setup_checklist_clears_once_the_account_is_ready(): void
    {
        AvailabilityRule::factory()->for($this->owner)->create();
        $this->owner->update(['business_name' => 'Manageable Studio']);

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('setupSteps', fn (array $steps): bool => collect($steps)
                ->whereIn('label', ['Add an event type', 'Set your working hours', 'Name your business'])
                ->every(fn (array $step): bool => $step['done']));
    }

    public function test_an_owner_never_sees_another_owners_bookings(): void
    {
        $otherEventType = EventType::factory()->create(['name' => 'Someone Elses Call']);

        Booking::factory()
            ->for($otherEventType)
            ->startingAt(CarbonImmutable::parse('2026-11-20 09:00:00', 'UTC'))
            ->create(['user_id' => $otherEventType->user_id, 'customer_name' => 'Not My Customer']);

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Not My Customer')
            ->assertViewHas('stats', fn (array $stats): bool => $stats['upcoming'] === 0);
    }

    public function test_the_booking_link_is_shown_once_there_is_an_event_type(): void
    {
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('booking.show', ['user' => $this->owner, 'eventType' => $this->eventType->slug]));
    }

    public function test_the_left_panel_links_to_every_section(): void
    {
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('bookings.index'))
            ->assertSee(route('event-types.index'))
            ->assertSee(route('billing.index'))
            ->assertSee(route('settings.edit'))
            ->assertSee(route('api-credentials.index'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function bookingAt(string $startAt, array $attributes = []): Booking
    {
        return Booking::factory()
            ->for($this->eventType)
            ->startingAt(CarbonImmutable::parse($startAt, 'UTC'), $this->eventType->duration_minutes)
            ->create([...['user_id' => $this->owner->id], ...$attributes]);
    }
}
