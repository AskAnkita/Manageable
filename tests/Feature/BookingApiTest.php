<?php

namespace Tests\Feature;

use App\Models\ApiCredential;
use App\Models\AvailabilityRule;
use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\ApiCredentialFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private EventType $eventType;

    private ApiCredential $credential;

    protected function setUp(): void
    {
        parent::setUp();

        // A Wednesday, so the weekday availability rules below are in the window.
        CarbonImmutable::setTestNow('2026-11-11 06:00:00');

        $this->owner = User::factory()->create(['timezone' => 'UTC']);

        $this->eventType = EventType::factory()->for($this->owner)->create([
            'name' => 'Intro Call',
            'slug' => 'intro-call',
            'duration_minutes' => 30,
        ]);

        foreach (range(1, 5) as $weekday) {
            AvailabilityRule::factory()->for($this->owner)->onDay($weekday)->create();
        }

        $this->credential = ApiCredential::factory()->for($this->owner)->create();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_a_request_without_a_credential_is_rejected(): void
    {
        $this->getJson('/api/v1/event-types')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Send your client ID and secret with every request.');
    }

    public function test_a_wrong_secret_is_rejected(): void
    {
        $this->getJson('/api/v1/event-types', [
            'X-Client-Id' => $this->credential->client_id,
            'X-Client-Secret' => 'mgb_sk_wrong',
        ])->assertUnauthorized();
    }

    public function test_a_revoked_credential_is_rejected(): void
    {
        $this->credential->update(['revoked_at' => now()]);

        $this->signed('get', '/api/v1/event-types')->assertUnauthorized();
    }

    public function test_basic_auth_works_as_well_as_headers(): void
    {
        $this->getJson('/api/v1/event-types', [
            'Authorization' => 'Basic '.base64_encode($this->credential->client_id.':'.ApiCredentialFactory::TEST_SECRET),
        ])->assertOk()->assertJsonPath('data.0.slug', 'intro-call');
    }

    public function test_using_a_credential_records_when_it_was_last_used(): void
    {
        $this->assertNull($this->credential->last_used_at);

        $this->signed('get', '/api/v1/event-types')->assertOk();

        $this->assertNotNull($this->credential->fresh()->last_used_at);
    }

    public function test_the_event_types_endpoint_lists_only_active_ones(): void
    {
        EventType::factory()->for($this->owner)->inactive()->create(['name' => 'Paused Call']);

        $this->signed('get', '/api/v1/event-types')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Intro Call')
            ->assertJsonPath('data.0.duration_minutes', 30);
    }

    public function test_a_credential_cannot_read_another_accounts_event_types(): void
    {
        EventType::factory()->create(['slug' => 'their-call', 'name' => 'Their Call']);

        $this->signed('get', '/api/v1/event-types')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissing(['name' => 'Their Call']);

        $this->signed('get', '/api/v1/event-types/their-call')->assertNotFound();
    }

    public function test_the_slots_endpoint_returns_free_times(): void
    {
        $response = $this->signed('get', '/api/v1/event-types/intro-call/slots?days=2')
            ->assertOk()
            ->assertJsonPath('meta.event_type', 'intro-call')
            ->assertJsonPath('meta.duration_minutes', 30);

        $slots = $response->json('data');

        $this->assertNotEmpty($slots);
        $this->assertArrayHasKey('start_at', $slots[0]);
        $this->assertArrayHasKey('end_at', $slots[0]);
    }

    public function test_the_slots_endpoint_rejects_a_window_beyond_the_booking_window(): void
    {
        $this->signed('get', '/api/v1/event-types/intro-call/slots?days=90')
            ->assertStatus(422)
            ->assertJsonValidationErrors('days');
    }

    public function test_a_slot_can_be_booked_through_the_api(): void
    {
        $start = $this->firstSlot();

        $this->signed('post', '/api/v1/bookings', [
            'event_type' => 'intro-call',
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
            'start_at' => $start,
            'timezone' => 'Asia/Kolkata',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.customer.name', 'Priya Nair')
            ->assertJsonPath('data.customer.timezone', 'Asia/Kolkata')
            ->assertJsonPath('data.event_type.slug', 'intro-call');

        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->owner->id,
            'customer_email' => 'priya@example.com',
            'status' => 'confirmed',
        ]);
    }

    public function test_booking_a_time_that_was_never_offered_is_refused(): void
    {
        $this->signed('post', '/api/v1/bookings', [
            'event_type' => 'intro-call',
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
            'start_at' => '2026-11-15T03:17:00+00:00',
        ])->assertStatus(409);

        $this->assertSame(0, Booking::count());
    }

    public function test_the_same_slot_cannot_be_booked_twice(): void
    {
        $start = $this->firstSlot();
        $payload = [
            'event_type' => 'intro-call',
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
            'start_at' => $start,
        ];

        $this->signed('post', '/api/v1/bookings', $payload)->assertCreated();
        $this->signed('post', '/api/v1/bookings', $payload)->assertStatus(409);

        $this->assertSame(1, Booking::count());
    }

    public function test_booking_validates_its_input(): void
    {
        $this->signed('post', '/api/v1/bookings', [
            'event_type' => 'intro-call',
            'name' => '',
            'email' => 'not-an-email',
            'start_at' => '',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'start_at']);
    }

    public function test_a_paused_event_type_cannot_be_booked(): void
    {
        $this->eventType->update(['is_active' => false]);

        $this->signed('post', '/api/v1/bookings', [
            'event_type' => 'intro-call',
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
            'start_at' => CarbonImmutable::parse('2026-11-12 09:00:00', 'UTC')->toIso8601String(),
        ])->assertNotFound();
    }

    public function test_the_bookings_endpoint_lists_only_this_accounts_bookings(): void
    {
        Booking::factory()->for($this->eventType)->create([
            'user_id' => $this->owner->id,
            'customer_name' => 'My Customer',
        ]);

        $theirEventType = EventType::factory()->create();
        Booking::factory()->for($theirEventType)->create([
            'user_id' => $theirEventType->user_id,
            'customer_name' => 'Their Customer',
        ]);

        $this->signed('get', '/api/v1/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.name', 'My Customer');
    }

    public function test_bookings_can_be_filtered_by_status(): void
    {
        Booking::factory()->for($this->eventType)->create(['user_id' => $this->owner->id]);
        Booking::factory()->for($this->eventType)->cancelled()->create([
            'user_id' => $this->owner->id,
            'customer_name' => 'Cancelled Customer',
        ]);

        $this->signed('get', '/api/v1/bookings?status=cancelled')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.name', 'Cancelled Customer');
    }

    public function test_a_booking_can_be_cancelled_through_the_api(): void
    {
        $booking = Booking::factory()->for($this->eventType)->create(['user_id' => $this->owner->id]);

        $this->signed('delete', "/api/v1/bookings/{$booking->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_another_accounts_booking_cannot_be_read_or_cancelled(): void
    {
        $theirEventType = EventType::factory()->create();
        $theirs = Booking::factory()->for($theirEventType)->create(['user_id' => $theirEventType->user_id]);

        $this->signed('get', "/api/v1/bookings/{$theirs->id}")->assertNotFound();
        $this->signed('delete', "/api/v1/bookings/{$theirs->id}")->assertNotFound();

        $this->assertSame('confirmed', $theirs->fresh()->status);
    }

    public function test_cancelling_frees_the_slot_for_someone_else(): void
    {
        $start = $this->firstSlot();
        $payload = [
            'event_type' => 'intro-call',
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
            'start_at' => $start,
        ];

        $id = $this->signed('post', '/api/v1/bookings', $payload)->json('data.id');
        $this->signed('delete', "/api/v1/bookings/{$id}")->assertOk();

        $this->signed('post', '/api/v1/bookings', [...$payload, 'name' => 'Rahul Menon'])->assertCreated();
    }

    /**
     * Sign a request with the credential made in setUp.
     *
     * @param  array<string, mixed>  $payload
     */
    private function signed(string $method, string $uri, array $payload = []): TestResponse
    {
        return $this->json(strtoupper($method), $uri, $payload, [
            'X-Client-Id' => $this->credential->client_id,
            'X-Client-Secret' => ApiCredentialFactory::TEST_SECRET,
        ]);
    }

    private function firstSlot(): string
    {
        $slots = $this->signed('get', '/api/v1/event-types/intro-call/slots?days=3')->json('data');

        $this->assertNotEmpty($slots, 'Expected the event type to have free slots in the test window.');

        return $slots[0]['start_at'];
    }
}
