<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private EventType $eventType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'name' => 'Anki Gupta',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->eventType = EventType::factory()->for($this->owner)->create([
            'name' => 'Intro Call',
            'duration_minutes' => 30,
        ]);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('bookings.index'))->assertRedirect(route('login'));
    }

    public function test_the_upcoming_list_shows_the_owners_next_bookings(): void
    {
        $this->bookingAt('2026-12-01 09:00:00', ['customer_name' => 'Priya Nair']);

        $this->actingAs($this->owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Intro Call')
            ->assertSee('Priya Nair')
            ->assertSee('Confirmed');
    }

    public function test_the_upcoming_list_hides_past_and_cancelled_bookings(): void
    {
        $this->bookingAt('2026-12-01 09:00:00', ['customer_name' => 'Priya Nair']);
        $this->bookingAt('2026-10-01 09:00:00', ['customer_name' => 'Rahul Menon']);
        $this->bookingAt('2026-12-02 09:00:00', ['customer_name' => 'Divya Shah', 'status' => 'cancelled']);

        $this->actingAs($this->owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Priya Nair')
            ->assertDontSee('Rahul Menon')
            ->assertDontSee('Divya Shah');
    }

    public function test_the_past_filter_lists_bookings_that_have_already_started(): void
    {
        $this->bookingAt('2026-10-01 09:00:00', ['customer_name' => 'Rahul Menon']);
        $this->bookingAt('2026-12-01 09:00:00', ['customer_name' => 'Priya Nair']);

        $this->actingAs($this->owner)
            ->get(route('bookings.index', ['filter' => 'past']))
            ->assertOk()
            ->assertSee('Rahul Menon')
            ->assertDontSee('Priya Nair');
    }

    public function test_the_cancelled_filter_lists_only_cancelled_bookings(): void
    {
        $this->bookingAt('2026-12-01 09:00:00', ['customer_name' => 'Divya Shah', 'status' => 'cancelled']);
        $this->bookingAt('2026-12-02 09:00:00', ['customer_name' => 'Priya Nair']);

        $this->actingAs($this->owner)
            ->get(route('bookings.index', ['filter' => 'cancelled']))
            ->assertOk()
            ->assertSee('Divya Shah')
            ->assertDontSee('Priya Nair');
    }

    public function test_an_unrecognised_filter_falls_back_to_the_upcoming_list(): void
    {
        $this->bookingAt('2026-12-01 09:00:00', ['customer_name' => 'Priya Nair']);

        $this->actingAs($this->owner)
            ->get(route('bookings.index', ['filter' => 'everything']))
            ->assertOk()
            ->assertViewHas('filter', 'upcoming')
            ->assertSee('Priya Nair');
    }

    public function test_an_owner_never_sees_another_owners_bookings(): void
    {
        $otherEventType = EventType::factory()->create(['name' => 'Someone Elses Call']);

        Booking::factory()
            ->for($otherEventType)
            ->startingAt(CarbonImmutable::parse('2026-12-01 09:00:00', 'UTC'))
            ->create([
                'user_id' => $otherEventType->user_id,
                'customer_name' => 'Not My Customer',
            ]);

        $this->actingAs($this->owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertDontSee('Not My Customer')
            ->assertDontSee('Someone Elses Call');
    }

    public function test_booking_times_are_shown_in_the_owners_timezone_alongside_the_guests(): void
    {
        $this->bookingAt('2026-12-01 09:00:00', ['customer_timezone' => 'UTC']);

        $this->actingAs($this->owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Asia/Kolkata')
            ->assertSee('2:30 PM')
            ->assertSee('3:00 PM')
            ->assertSeeText('Guest time zone: UTC');
    }

    public function test_each_filter_shows_how_many_bookings_it_holds(): void
    {
        $this->bookingAt('2026-12-01 09:00:00');
        $this->bookingAt('2026-12-01 10:00:00');
        $this->bookingAt('2026-10-01 09:00:00');
        $this->bookingAt('2026-12-02 09:00:00', ['status' => 'cancelled']);
        $this->bookingAt('2026-12-02 10:00:00', ['status' => 'cancelled']);
        $this->bookingAt('2026-12-02 11:00:00', ['status' => 'cancelled']);

        $this->actingAs($this->owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertViewHas('counts', ['upcoming' => 2, 'past' => 1, 'cancelled' => 3])
            ->assertSeeTextInOrder(['Upcoming', '2', 'Past', '1', 'Cancelled', '3']);
    }

    public function test_the_next_booking_is_highlighted_above_the_list(): void
    {
        $this->bookingAt('2026-12-05 09:00:00', ['customer_name' => 'Later Customer']);
        $this->bookingAt('2026-12-01 09:00:00', ['customer_name' => 'Soonest Customer']);

        $this->actingAs($this->owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSeeTextInOrder(['Next up', 'Intro Call with Soonest Customer']);
    }

    public function test_the_upcoming_list_explains_itself_when_there_is_nothing_booked(): void
    {
        $this->actingAs($this->owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSeeText('No upcoming bookings. Share your booking link and they will appear here.');
    }

    public function test_the_chosen_filter_is_kept_in_the_pagination_links(): void
    {
        foreach (range(1, 16) as $hour) {
            $this->bookingAt(CarbonImmutable::parse('2026-12-02 00:00:00', 'UTC')->addHours($hour)->toDateTimeString(), [
                'status' => 'cancelled',
            ]);
        }

        $this->actingAs($this->owner)
            ->get(route('bookings.index', ['filter' => 'cancelled']))
            ->assertOk()
            ->assertSee(route('bookings.index', ['filter' => 'cancelled', 'page' => 2]));
    }

    public function test_the_header_sends_a_signed_in_visitor_to_their_dashboard(): void
    {
        $this->actingAs($this->owner)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('dashboard'))
            ->assertSee(route('logout'));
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
