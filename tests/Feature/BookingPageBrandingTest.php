<?php

namespace Tests\Feature;

use App\Enums\ColourScheme;
use App\Enums\Plan;
use App\Enums\ThemeCorners;
use App\Enums\ThemeFont;
use App\Models\AvailabilityRule;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingPageBrandingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-02 00:00:00', 'UTC'));

        $this->owner = User::factory()->create(['timezone' => 'UTC', 'name' => 'Anki Gupta']);
    }

    public function test_a_guest_cannot_reach_the_branding_editor(): void
    {
        $this->get(route('settings.branding.edit'))->assertRedirect(route('login'));
    }

    public function test_the_editor_previews_the_owners_own_booking_page(): void
    {
        $this->withBookingPage();

        $this->actingAs($this->owner)
            ->get(route('settings.branding.edit'))
            ->assertOk()
            ->assertSee('Booking page branding')
            ->assertSee(route('booking.show', [
                'user' => $this->owner,
                'eventType' => 'intro-call',
                'preview' => 1,
            ]));
    }

    public function test_the_editor_offers_a_way_back_to_settings(): void
    {
        $this->actingAs($this->owner)
            ->get(route('settings.branding.edit'))
            ->assertOk()
            ->assertSee('href="'.route('settings.edit').'#branding"', false)
            ->assertSee('Back to settings')
            ->assertSee('You have unsaved changes');
    }

    public function test_saving_on_the_way_out_lands_where_the_owner_was_going(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), [
                'brand_color' => '#123456',
                'continue_to' => '/settings#branding',
            ])
            ->assertRedirect('/settings#branding');

        $this->assertSame('#123456', $this->owner->fresh()->brand_accent);
    }

    public function test_a_save_cannot_be_redirected_off_the_site(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), [
                'brand_color' => '#123456',
                'continue_to' => 'https://example.com/phish',
            ])
            ->assertSessionHasErrors('continue_to');

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), [
                'brand_color' => '#123456',
                'continue_to' => '//example.com/phish',
            ])
            ->assertSessionHasErrors('continue_to');
    }

    public function test_the_editor_points_at_a_first_event_type_when_there_is_nothing_to_preview(): void
    {
        $this->actingAs($this->owner)
            ->get(route('settings.branding.edit'))
            ->assertOk()
            ->assertSee('Nothing to preview yet')
            ->assertSee(route('event-types.create'));
    }

    public function test_the_preview_shows_the_booking_card_without_the_page_chrome(): void
    {
        $this->withBookingPage();

        $url = ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC'];

        $this->get(route('booking.show', $url))
            ->assertOk()
            ->assertSee('data-page-chrome', false);

        $this->get(route('booking.show', $url + ['preview' => 1]))
            ->assertOk()
            ->assertDontSee('data-page-chrome', false)
            ->assertSee('Intro Call');
    }

    public function test_the_owners_own_preview_shows_sample_times_when_no_hours_are_set(): void
    {
        $this->withBookingPage();
        $this->owner->availabilityRules()->delete();

        $url = route('booking.show', [
            'user' => $this->owner,
            'eventType' => 'intro-call',
            'tz' => 'UTC',
            'preview' => 1,
        ]);

        $this->actingAs($this->owner)
            ->get($url)
            ->assertOk()
            ->assertSee('9:00 AM')
            ->assertDontSee('No open times right now');
    }

    public function test_sample_times_are_never_shown_to_a_guest(): void
    {
        $this->withBookingPage();
        $this->owner->availabilityRules()->delete();

        $this->get(route('booking.show', [
            'user' => $this->owner,
            'eventType' => 'intro-call',
            'tz' => 'UTC',
            'preview' => 1,
        ]))
            ->assertOk()
            ->assertSee('No open times right now');
    }

    public function test_a_sample_time_cannot_actually_be_booked(): void
    {
        $this->withBookingPage();
        $this->owner->availabilityRules()->delete();

        $this->actingAs($this->owner)
            ->post(route('booking.store', ['user' => $this->owner, 'eventType' => 'intro-call']), [
                'name' => 'Sam Sample',
                'email' => 'sam@example.com',
                'tz' => 'UTC',
                'start' => CarbonImmutable::now('UTC')->addDay()->setTime(9, 0)->toIso8601String(),
            ])
            ->assertSessionHasErrors('start');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_an_owner_on_any_plan_can_save_a_theme_colour(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), ['brand_color' => '#4338CA'])
            ->assertRedirect(route('settings.branding.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $this->owner->id,
            'brand_color' => '#4338ca',
        ]);
    }

    public function test_a_colour_that_is_not_a_hex_value_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), ['brand_color' => 'rebeccapurple'])
            ->assertSessionHasErrors('brand_color');

        $this->assertNull($this->owner->fresh()->brand_color);
    }

    public function test_clearing_the_colour_returns_the_page_to_the_default_accent(): void
    {
        $this->owner->update(['brand_color' => '#4338ca']);

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), ['brand_color' => '']);

        $owner = $this->owner->fresh();

        $this->assertNull($owner->brand_color);
        $this->assertSame(User::DEFAULT_BRAND_COLOR, $owner->brand_accent);
    }

    public function test_the_booking_page_is_painted_in_the_chosen_colour(): void
    {
        $this->withBookingPage();
        $this->owner->update(['brand_color' => '#4338ca']);

        $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('--color-brand-500: #4338ca;', false);
    }

    public function test_an_owner_can_save_the_rest_of_the_theme(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), [
                'scheme' => 'charcoal',
                'colours' => ['dot' => '#FF8800'],
                'corners' => 'round',
                'font' => 'serif',
                'headline' => 'Pick a time that suits you',
                'note' => '1',
            ])
            ->assertRedirect(route('settings.branding.edit'));

        $theme = $this->owner->fresh()->booking_theme;

        $this->assertSame(ColourScheme::Charcoal, $theme['scheme']);
        $this->assertSame('#1e1e1e', $theme['colours']['card']);
        $this->assertSame('#ff8800', $theme['colours']['dot']);
        $this->assertSame(ThemeCorners::Round, $theme['corners']);
        $this->assertSame(ThemeFont::Serif, $theme['font']);
        $this->assertSame('Pick a time that suits you', $theme['headline']);
        $this->assertTrue($theme['note']);
    }

    public function test_an_option_that_is_not_offered_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), ['corners' => 'bevelled'])
            ->assertSessionHasErrors('corners');

        $this->assertSame(ThemeCorners::Soft, $this->owner->fresh()->booking_theme['corners']);
    }

    public function test_a_dark_card_turns_the_text_on_it_light(): void
    {
        $this->withBookingPage();
        $this->owner->update(['booking_theme' => ['scheme' => 'charcoal']]);

        $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('--color-surface: #1e1e1e;', false)
            ->assertSee('--color-ink: #f4f4f4;', false);
    }

    public function test_a_light_card_keeps_dark_text(): void
    {
        $this->withBookingPage();
        $this->owner->update(['booking_theme' => ['scheme' => 'paper']]);

        $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('--color-surface: #fbf7f0;', false)
            ->assertSee('--color-ink: #221c14;', false);
    }

    public function test_the_booking_page_wears_the_whole_theme(): void
    {
        $this->withBookingPage();

        $this->owner->update([
            'booking_theme' => [
                'scheme' => 'charcoal',
                'colours' => ['card' => '#1f1f1f'],
                'corners' => 'round',
                'font' => 'mono',
                'headline' => 'Pick a time that suits you',
                'note' => false,
            ],
        ]);

        $response = $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('--color-surface: #1f1f1f;', false)
            ->assertSee('--radius-card: 1.5rem;', false)
            ->assertSee('Pick a time that suits you');

        $response->assertDontSee('data-booking-note', false);
    }

    public function test_the_live_availability_line_is_shown_by_default(): void
    {
        $this->withBookingPage();

        $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('data-booking-note', false);
    }

    public function test_each_colour_in_a_scheme_can_be_changed_on_its_own(): void
    {
        $this->withBookingPage();

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), [
                'scheme' => 'classic',
                'brand_color' => '#c8306f',
                'colours' => [
                    'available' => '#ffe9f2',
                    'available_ink' => '#7a1038',
                    'dot' => '#ff8800',
                    'disabled' => '#d9d9d9',
                ],
            ])
            ->assertRedirect(route('settings.branding.edit'));

        $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('--color-brand-500: #c8306f;', false)
            ->assertSee('--color-brand-50: #ffe9f2;', false)
            ->assertSee('--color-brand-700: #7a1038;', false)
            ->assertSee('--color-dot: #ff8800;', false)
            ->assertSee('--color-ink-faint: #d9d9d9;', false);
    }

    public function test_changing_scheme_brings_its_own_colours_with_it(): void
    {
        $this->owner->update(['booking_theme' => [
            'scheme' => 'classic',
            'colours' => ['dot' => '#ff8800'],
        ]]);

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), ['scheme' => 'forest']);

        $colours = $this->owner->fresh()->booking_theme['colours'];

        $this->assertSame('#15241f', $colours['card']);
        $this->assertSame('#34d399', $colours['dot']);
    }

    public function test_a_colour_that_is_not_a_hex_value_is_rejected_in_a_scheme(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), [
                'scheme' => 'classic',
                'colours' => ['dot' => 'hotpink'],
            ])
            ->assertSessionHasErrors('colours.dot');
    }

    public function test_only_the_picked_date_is_filled_in_by_default(): void
    {
        $this->withBookingPage();

        $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            // Dates with times are plain; the fill is reserved for the picked one.
            ->assertDontSee('bg-brand-50 text-brand-700', false)
            ->assertSee('aria-pressed:bg-brand-500', false);
    }

    public function test_an_owner_can_ask_for_every_open_date_to_be_tinted(): void
    {
        $this->withBookingPage();

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), ['tint_dates' => '1'])
            ->assertRedirect(route('settings.branding.edit'));

        $this->assertTrue($this->owner->fresh()->booking_theme['tint_dates']);

        $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('bg-brand-50 text-brand-700', false);
    }

    public function test_a_free_plan_owner_cannot_upload_a_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), [
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertSessionHasErrors('logo');

        $this->assertNull($this->owner->fresh()->logo_path);
        Storage::disk('public')->assertDirectoryEmpty('/');
    }

    public function test_a_free_plan_owner_is_told_the_logo_is_a_starter_feature(): void
    {
        $this->withBookingPage();

        $this->actingAs($this->owner)
            ->get(route('settings.branding.edit'))
            ->assertOk()
            ->assertSee('Your own logo comes with Starter');
    }

    public function test_a_starter_owner_can_upload_a_logo_and_it_replaces_the_mark(): void
    {
        Storage::fake('public');

        $this->owner->update(['plan' => Plan::Starter]);
        $this->withBookingPage();

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), [
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect(route('settings.branding.edit'));

        $logoPath = $this->owner->fresh()->logo_path;

        $this->assertNotNull($logoPath);
        Storage::disk('public')->assertExists($logoPath);

        $this->get(route('booking.show', ['user' => $this->owner, 'eventType' => 'intro-call', 'tz' => 'UTC']))
            ->assertOk()
            ->assertSee('data-brand-logo', false);
    }

    public function test_a_starter_owner_can_remove_their_logo(): void
    {
        Storage::fake('public');

        $this->owner->update(['plan' => Plan::Starter]);
        $logoPath = UploadedFile::fake()->image('logo.png')->store('logos', 'public');
        $this->owner->update(['logo_path' => $logoPath]);

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), ['remove_logo' => '1']);

        $this->assertNull($this->owner->fresh()->logo_path);
        Storage::disk('public')->assertMissing($logoPath);
    }

    public function test_saving_a_colour_leaves_the_logo_alone(): void
    {
        Storage::fake('public');

        $this->owner->update(['plan' => Plan::Starter]);
        $logoPath = UploadedFile::fake()->image('logo.png')->store('logos', 'public');
        $this->owner->update(['logo_path' => $logoPath]);

        $this->actingAs($this->owner)
            ->post(route('settings.branding.update'), ['brand_color' => '#0b5cd5']);

        $this->assertSame($logoPath, $this->owner->fresh()->logo_path);
        Storage::disk('public')->assertExists($logoPath);
    }

    /**
     * Give the owner something a guest could actually book, so the booking page
     * and the editor's preview both have a page to render.
     */
    private function withBookingPage(): void
    {
        EventType::factory()->for($this->owner)->create([
            'name' => 'Intro Call',
            'slug' => 'intro-call',
            'duration_minutes' => 30,
            'buffer_minutes' => 0,
        ]);

        AvailabilityRule::factory()->for($this->owner)->onDay(1)->create([
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);
    }
}
