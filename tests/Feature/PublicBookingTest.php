<?php

namespace Tests\Feature;

use App\Models\AvailabilityRule;
use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private EventType $eventType;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday, 2 November 2026 at midnight UTC, so the rule below is always in the future.
        $this->travelTo(CarbonImmutable::parse('2026-11-02 00:00:00', 'UTC'));

        $this->user = User::factory()->create(['timezone' => 'UTC', 'name' => 'Anki Gupta']);
        $this->eventType = EventType::factory()->for($this->user)->create([
            'name' => 'Intro Call',
            'slug' => 'intro-call',
            'duration_minutes' => 30,
            'buffer_minutes' => 0,
        ]);

        AvailabilityRule::factory()->for($this->user)->onDay(1)->create([
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);
    }

    public function test_a_page_with_nothing_open_shows_the_empty_state_and_no_calendar(): void
    {
        $this->user->availabilityRules()->delete();

        $this->get(route('booking.show', ['user' => $this->user, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('No open times right now')
            ->assertDontSee('data-month=', false);
    }

    public function test_the_booking_page_lists_open_slots(): void
    {
        $this->get(route('booking.show', ['user' => $this->user, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('Intro Call')
            ->assertSee('Monday, 2 November')
            ->assertSee('9:00 AM')
            ->assertSee('9:30 AM');
    }

    public function test_the_booking_page_shows_a_month_calendar(): void
    {
        $this->get(route('booking.show', ['user' => $this->user, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('data-date="2026-11-02"', false);
    }

    public function test_a_failed_submission_reopens_the_confirm_step_on_the_same_slot(): void
    {
        $bookingPage = route('booking.show', ['user' => $this->user, 'eventType' => 'intro-call', 'tz' => 'UTC']);

        $this->from($bookingPage)
            ->post(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
                'name' => 'Priya Customer',
                'email' => 'not-an-email',
                'start' => '2026-11-02T09:00:00+00:00',
                'tz' => 'UTC',
            ])
            ->assertRedirect($bookingPage);

        $this->get($bookingPage)
            ->assertOk()
            ->assertSee('Confirm your booking')
            ->assertSee('value="2026-11-02T09:00:00+00:00"', false);
    }

    public function test_a_visitor_can_book_an_open_slot(): void
    {
        $this->post(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
            'name' => 'Priya Customer',
            'email' => 'priya@example.com',
            'start' => '2026-11-02T09:00:00+00:00',
            'tz' => 'UTC',
        ])->assertRedirect();

        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->user->id,
            'customer_name' => 'Priya Customer',
            'customer_email' => 'priya@example.com',
            'status' => 'confirmed',
            'start_at' => '2026-11-02 09:00:00',
            'end_at' => '2026-11-02 09:30:00',
        ]);
    }

    public function test_the_dialog_confirms_a_booking_without_leaving_the_page(): void
    {
        $this->postJson(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
            'name' => 'Priya Customer',
            'email' => 'priya@example.com',
            'start' => '2026-11-02T09:00:00+00:00',
            'tz' => 'UTC',
        ])
            ->assertOk()
            ->assertJson([
                'when' => 'Monday, 2 November 2026 at 9:00 AM',
                'email' => 'priya@example.com',
            ]);

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_the_dialog_is_told_when_a_slot_was_taken_first(): void
    {
        Booking::factory()->for($this->eventType)->startingAt(
            CarbonImmutable::parse('2026-11-02 09:00:00', 'UTC'),
        )->create(['user_id' => $this->user->id]);

        $this->postJson(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
            'name' => 'Priya Customer',
            'email' => 'priya@example.com',
            'start' => '2026-11-02T09:00:00+00:00',
            'tz' => 'UTC',
        ])->assertStatus(422)->assertJsonValidationErrors('start');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_a_booking_keeps_a_browser_timezone_alias(): void
    {
        $this->post(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
            'name' => 'Priya Customer',
            'email' => 'priya@example.com',
            'start' => '2026-11-02T09:00:00+00:00',
            'tz' => 'Asia/Calcutta',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('bookings', [
            'customer_email' => 'priya@example.com',
            'customer_timezone' => 'Asia/Calcutta',
        ]);
    }

    public function test_a_booking_falls_back_to_the_host_timezone_when_the_sent_one_is_not_recognised(): void
    {
        $this->post(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
            'name' => 'Priya Customer',
            'email' => 'priya@example.com',
            'start' => '2026-11-02T09:00:00+00:00',
            'tz' => 'Moon/Base',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('bookings', [
            'customer_email' => 'priya@example.com',
            'customer_timezone' => $this->user->timezone,
        ]);
    }

    public function test_a_time_outside_the_availability_rules_cannot_be_booked(): void
    {
        $this->post(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
            'name' => 'Priya Customer',
            'email' => 'priya@example.com',
            'start' => '2026-11-02T14:00:00+00:00',
            'tz' => 'UTC',
        ])->assertSessionHasErrors('start');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_a_slot_that_is_already_booked_cannot_be_booked_again(): void
    {
        Booking::factory()->for($this->eventType)->startingAt(
            CarbonImmutable::parse('2026-11-02 09:00:00', 'UTC'),
        )->create(['user_id' => $this->user->id]);

        $this->post(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
            'name' => 'Priya Customer',
            'email' => 'priya@example.com',
            'start' => '2026-11-02T09:00:00+00:00',
            'tz' => 'UTC',
        ])->assertSessionHasErrors('start');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_the_booking_form_requires_a_valid_email(): void
    {
        $this->post(route('booking.store', ['user' => $this->user, 'eventType' => 'intro-call']), [
            'name' => 'Priya Customer',
            'email' => 'not-an-email',
            'start' => '2026-11-02T09:00:00+00:00',
            'tz' => 'UTC',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('bookings', 0);
    }
}
