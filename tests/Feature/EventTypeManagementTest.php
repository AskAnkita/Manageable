<?php

namespace Tests\Feature;

use App\Enums\Plan;
use App\Models\EventType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['plan' => Plan::Starter]);
    }

    public function test_a_guest_cannot_reach_the_events_page(): void
    {
        $this->get(route('event-types.index'))->assertRedirect(route('login'));
    }

    public function test_an_owner_can_create_an_event_type(): void
    {
        $this->actingAs($this->owner)
            ->post(route('event-types.store'), [
                'name' => 'Discovery Call',
                'duration_minutes' => 45,
                'buffer_minutes' => 10,
                'is_active' => '1',
            ])
            ->assertRedirect(route('event-types.index'));

        $this->assertDatabaseHas('event_types', [
            'user_id' => $this->owner->id,
            'name' => 'Discovery Call',
            'slug' => 'discovery-call',
            'duration_minutes' => 45,
            'buffer_minutes' => 10,
            'is_active' => true,
        ]);
    }

    public function test_an_unchecked_active_box_pauses_the_event_type(): void
    {
        $this->actingAs($this->owner)
            ->post(route('event-types.store'), [
                'name' => 'Paused Call',
                'duration_minutes' => 30,
            ]);

        $this->assertDatabaseHas('event_types', ['name' => 'Paused Call', 'is_active' => false]);
    }

    public function test_a_clashing_slug_gets_a_counter_rather_than_failing(): void
    {
        EventType::factory()->for($this->owner)->create(['name' => 'Taken', 'slug' => 'discovery-call']);

        $this->actingAs($this->owner)
            ->post(route('event-types.store'), ['name' => 'Discovery Call', 'duration_minutes' => 30]);

        $this->assertDatabaseHas('event_types', ['name' => 'Discovery Call', 'slug' => 'discovery-call-2']);
    }

    public function test_two_event_types_may_not_share_a_name_on_one_account(): void
    {
        EventType::factory()->for($this->owner)->create(['name' => 'Intro Call']);

        $this->actingAs($this->owner)
            ->post(route('event-types.store'), ['name' => 'Intro Call', 'duration_minutes' => 30])
            ->assertSessionHasErrors('name');
    }

    public function test_the_length_must_be_a_sensible_number_of_minutes(): void
    {
        $this->actingAs($this->owner)
            ->post(route('event-types.store'), ['name' => 'Marathon', 'duration_minutes' => 900])
            ->assertSessionHasErrors('duration_minutes');
    }

    public function test_an_owner_can_update_their_event_type(): void
    {
        $eventType = EventType::factory()->for($this->owner)->create(['name' => 'Intro Call']);

        $this->actingAs($this->owner)
            ->put(route('event-types.update', $eventType), [
                'name' => 'Intro Chat',
                'duration_minutes' => 20,
                'buffer_minutes' => 5,
                'is_active' => '1',
            ])
            ->assertRedirect(route('event-types.index'));

        $this->assertDatabaseHas('event_types', [
            'id' => $eventType->id,
            'name' => 'Intro Chat',
            'slug' => 'intro-chat',
            'duration_minutes' => 20,
        ]);
    }

    public function test_an_owner_can_delete_their_event_type(): void
    {
        $eventType = EventType::factory()->for($this->owner)->create();

        $this->actingAs($this->owner)
            ->delete(route('event-types.destroy', $eventType))
            ->assertRedirect(route('event-types.index'));

        $this->assertDatabaseMissing('event_types', ['id' => $eventType->id]);
    }

    public function test_another_owners_event_type_is_not_found(): void
    {
        $theirs = EventType::factory()->create();

        $this->actingAs($this->owner)->get(route('event-types.edit', $theirs))->assertNotFound();
        $this->actingAs($this->owner)->delete(route('event-types.destroy', $theirs))->assertNotFound();

        $this->assertDatabaseHas('event_types', ['id' => $theirs->id]);
    }

    public function test_the_free_plan_stops_at_one_event_type(): void
    {
        $free = User::factory()->create(['plan' => Plan::Free]);
        EventType::factory()->for($free)->create();

        $this->actingAs($free)
            ->post(route('event-types.store'), ['name' => 'Second Call', 'duration_minutes' => 30])
            ->assertRedirect(route('billing.index'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('event_types', ['name' => 'Second Call']);
    }

    public function test_the_list_shows_each_event_types_public_link(): void
    {
        $eventType = EventType::factory()->for($this->owner)->create(['name' => 'Intro Call']);

        $this->actingAs($this->owner)
            ->get(route('event-types.index'))
            ->assertOk()
            ->assertSee('Intro Call')
            ->assertSee(route('booking.show', ['user' => $this->owner, 'eventType' => $eventType->slug]));
    }

    public function test_the_list_warns_when_no_working_hours_are_set(): void
    {
        EventType::factory()->for($this->owner)->create();

        $this->actingAs($this->owner)
            ->get(route('event-types.index'))
            ->assertOk()
            ->assertSeeText('You have no working hours set, so no times are being offered yet.');
    }
}
