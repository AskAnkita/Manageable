<?php

namespace Tests\Feature;

use App\Models\AvailabilityRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'name' => 'Anki Gupta',
            'email' => 'anki@example.com',
            'timezone' => 'Asia/Kolkata',
        ]);
    }

    public function test_a_guest_cannot_reach_settings(): void
    {
        $this->get(route('settings.edit'))->assertRedirect(route('login'));
    }

    public function test_the_time_zone_field_names_the_country_beside_each_zone(): void
    {
        $response = $this->actingAs($this->owner)->get(route('settings.edit'));

        $response->assertOk()
            ->assertSee('<optgroup label="India">', false)
            ->assertSee('Kolkata — India (GMT+05:30)', false)
            ->assertSee('data-search="kolkata india asia/kolkata asia kolkata', false);
    }

    public function test_a_zone_saved_under_an_older_name_is_still_selected(): void
    {
        $this->owner->update(['timezone' => 'Asia/Calcutta']);

        $response = $this->actingAs($this->owner)->get(route('settings.edit'));

        $response->assertOk()->assertSee('Times are in Calcutta — India (Asia/Calcutta).', false);

        $this->assertMatchesRegularExpression(
            '/<option\s+value="Asia\/Calcutta"[^>]*selected/',
            $response->getContent(),
        );
    }

    public function test_an_owner_can_save_their_business_details(): void
    {
        $this->actingAs($this->owner)
            ->put(route('settings.update'), [
                'name' => 'Anki Gupta',
                'business_name' => 'Manageable Studio',
                'notification_name' => 'Bookings desk',
                'notification_email' => 'bookings@example.com',
                'timezone' => 'Asia/Kolkata',
            ])
            ->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $this->owner->id,
            'business_name' => 'Manageable Studio',
            'notification_name' => 'Bookings desk',
            'notification_email' => 'bookings@example.com',
            'email' => 'anki@example.com',
        ]);
    }

    public function test_the_notification_email_falls_back_to_the_sign_in_address(): void
    {
        $this->assertSame('anki@example.com', $this->owner->booking_notification_email);

        $this->owner->update(['notification_email' => 'bookings@example.com']);

        $this->assertSame('bookings@example.com', $this->owner->fresh()->booking_notification_email);
    }

    public function test_the_business_name_is_what_guests_see_when_one_is_set(): void
    {
        $this->assertSame('Anki Gupta', $this->owner->display_name);

        $this->owner->update(['business_name' => 'Manageable Studio']);

        $this->assertSame('Manageable Studio', $this->owner->fresh()->display_name);
    }

    public function test_a_bad_notification_email_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->put(route('settings.update'), [
                'name' => 'Anki Gupta',
                'notification_email' => 'not-an-email',
                'timezone' => 'Asia/Kolkata',
            ])
            ->assertSessionHasErrors('notification_email');
    }

    public function test_an_unknown_timezone_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->put(route('settings.update'), [
                'name' => 'Anki Gupta',
                'timezone' => 'Mars/Olympus',
            ])
            ->assertSessionHasErrors('timezone');
    }

    public function test_an_owner_can_set_their_working_hours(): void
    {
        $this->actingAs($this->owner)
            ->put(route('settings.availability.update'), [
                'days' => [1 => '1', 3 => '1'],
                'start' => [1 => '09:00', 3 => '10:30'],
                'end' => [1 => '17:00', 3 => '15:00'],
            ])
            ->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('availability_rules', [
            'user_id' => $this->owner->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
        ]);

        $this->assertDatabaseHas('availability_rules', [
            'user_id' => $this->owner->id,
            'day_of_week' => 3,
            'end_time' => '15:00:00',
        ]);

        $this->assertSame(2, $this->owner->availabilityRules()->count());
    }

    public function test_unticking_a_day_removes_its_hours(): void
    {
        AvailabilityRule::factory()->for($this->owner)->onDay(1)->create();
        AvailabilityRule::factory()->for($this->owner)->onDay(2)->create();

        $this->actingAs($this->owner)
            ->put(route('settings.availability.update'), [
                'days' => [1 => '1'],
                'start' => [1 => '09:00'],
                'end' => [1 => '17:00'],
            ]);

        $this->assertSame([1], $this->owner->availabilityRules()->pluck('day_of_week')->all());
    }

    public function test_clearing_every_day_leaves_no_hours_at_all(): void
    {
        AvailabilityRule::factory()->for($this->owner)->onDay(1)->create();

        $this->actingAs($this->owner)
            ->put(route('settings.availability.update'), [])
            ->assertRedirect(route('settings.edit'));

        $this->assertSame(0, $this->owner->availabilityRules()->count());
    }

    public function test_an_end_time_at_or_before_the_start_is_ignored(): void
    {
        $this->actingAs($this->owner)
            ->put(route('settings.availability.update'), [
                'days' => [1 => '1'],
                'start' => [1 => '17:00'],
                'end' => [1 => '09:00'],
            ]);

        $this->assertSame(0, $this->owner->availabilityRules()->count());
    }

    public function test_saving_hours_twice_updates_rather_than_duplicates(): void
    {
        foreach (['09:00', '11:00'] as $start) {
            $this->actingAs($this->owner)->put(route('settings.availability.update'), [
                'days' => [1 => '1'],
                'start' => [1 => $start],
                'end' => [1 => '17:00'],
            ]);
        }

        $this->assertSame(1, $this->owner->availabilityRules()->count());
        $this->assertSame('11:00:00', $this->owner->availabilityRules()->first()->start_time);
    }

    public function test_the_page_says_the_sign_in_email_is_not_changed_here(): void
    {
        $this->actingAs($this->owner)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSeeText('Separate from your sign-in address.')
            ->assertSee('anki@example.com');
    }
}
