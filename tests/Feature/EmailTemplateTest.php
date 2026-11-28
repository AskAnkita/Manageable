<?php

namespace Tests\Feature;

use App\Enums\EmailScheme;
use App\Enums\Plan;
use App\Enums\ThemeCorners;
use App\Enums\ThemeFont;
use App\Mail\BookingConfirmed;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailTemplateTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-02 00:00:00', 'UTC'));

        $this->owner = User::factory()->create([
            'timezone' => 'UTC',
            'name' => 'Anki Gupta',
            'business_name' => 'Gupta Studio',
        ]);
    }

    public function test_a_guest_cannot_reach_the_email_template_editor(): void
    {
        $this->get(route('settings.email-template.edit'))->assertRedirect(route('login'));
        $this->get(route('settings.email-template.preview'))->assertRedirect(route('login'));
        $this->post(route('settings.email-template.preview.draft'))->assertRedirect(route('login'));
        $this->post(route('settings.email-template.test'))->assertRedirect(route('login'));
    }

    public function test_the_editor_offers_a_way_back_to_settings_and_previews_the_email(): void
    {
        $this->actingAs($this->owner)
            ->get(route('settings.email-template.edit'))
            ->assertOk()
            ->assertSee('Confirmation email')
            ->assertSee('href="'.route('settings.edit').'#email-template"', false)
            ->assertSee('Back to settings')
            ->assertSee(route('settings.email-template.preview'))
            ->assertSee(route('settings.email-template.preview.draft'));
    }

    public function test_settings_links_to_the_editor(): void
    {
        $this->actingAs($this->owner)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Confirmation email')
            ->assertSee(route('settings.email-template.edit'));
    }

    public function test_the_preview_renders_the_default_template_with_its_placeholders_filled_in(): void
    {
        EventType::factory()->for($this->owner)->create(['name' => 'Intro Call', 'duration_minutes' => 45]);

        $this->actingAs($this->owner)
            ->get(route('settings.email-template.preview'))
            ->assertOk()
            ->assertSee('Booking confirmed')
            ->assertSee('your Intro Call with Anki Gupta is confirmed')
            ->assertSee('Sent by Gupta Studio.')
            ->assertSee('45 minutes')
            ->assertSee('Add to calendar')
            // The product's own default accent, unchanged.
            ->assertSee(EmailScheme::Classic->colours()['accent'], false)
            ->assertDontSee('{{', false);
    }

    public function test_the_preview_works_before_the_owner_has_an_event_type(): void
    {
        $this->actingAs($this->owner)
            ->get(route('settings.email-template.preview'))
            ->assertOk()
            ->assertSee('your Intro call with Anki Gupta is confirmed')
            ->assertSee('30 minutes');
    }

    public function test_saving_stores_the_template_and_keeps_only_the_colours_that_differ(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.email-template.update'), [
                'scheme' => EmailScheme::Forest->value,
                'colours' => [
                    'accent' => '#FF8800',
                    // The scheme's own card colour, which is not worth storing.
                    'card' => EmailScheme::Forest->colours()['card'],
                ],
                'corners' => ThemeCorners::Round->value,
                'font' => ThemeFont::Serif->value,
                'heading' => "You're booked in",
                'details' => '1',
            ])
            ->assertRedirect(route('settings.email-template.edit'))
            ->assertSessionHas('status');

        $owner = $this->owner->fresh();
        $theme = $owner->email_theme;

        $this->assertSame(['accent' => '#ff8800'], $owner->getAttributes()['email_theme']
            ? json_decode($owner->getAttributes()['email_theme'], true)['colours']
            : null);

        $this->assertSame(EmailScheme::Forest, $theme['scheme']);
        $this->assertSame('#ff8800', $theme['colours']['accent']);
        $this->assertSame(EmailScheme::Forest->colours()['card'], $theme['colours']['card']);
        $this->assertSame(ThemeCorners::Round, $theme['corners']);
        $this->assertSame(ThemeFont::Serif, $theme['font']);
        $this->assertSame("You're booked in", $theme['heading']);
        $this->assertTrue($theme['details']);
        $this->assertFalse($theme['calendar_button']);
    }

    public function test_a_saved_template_is_what_the_preview_shows(): void
    {
        $this->actingAs($this->owner)->post(route('settings.email-template.update'), [
            'scheme' => EmailScheme::Forest->value,
            'heading' => 'See you on {{ date }}',
            'intro' => '',
            'footer' => '',
            'cancel_link' => '1',
        ]);

        $this->actingAs($this->owner)
            ->get(route('settings.email-template.preview'))
            ->assertOk()
            ->assertSee('See you on Wednesday, 4 November 2026')
            ->assertSee(EmailScheme::Forest->colours()['card'], false)
            ->assertSee('View your booking')
            ->assertDontSee('Add to calendar')
            ->assertDontSee('Booked for');
    }

    public function test_the_draft_preview_renders_the_posted_form_without_saving_it(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.email-template.preview.draft'), [
                'scheme' => EmailScheme::Midnight->value,
                'heading' => 'Draft heading',
            ])
            ->assertOk()
            ->assertSee('Draft heading')
            ->assertSee(EmailScheme::Midnight->colours()['card'], false);

        $this->assertNull($this->owner->fresh()->getAttributes()['email_theme']);
    }

    public function test_an_owner_can_send_themselves_a_test_of_the_unsaved_template(): void
    {
        Mail::fake();

        $this->owner->update(['notification_email' => 'bookings@gupta.test']);

        $this->actingAs($this->owner)
            ->post(route('settings.email-template.test'), [
                'subject' => 'A test of {{ event }}',
                'heading' => 'Unsaved heading',
            ])
            ->assertRedirect(route('settings.email-template.edit'))
            ->assertSessionHas('status');

        Mail::assertSent(BookingConfirmed::class, function (BookingConfirmed $mail): bool {
            return $mail->hasTo('bookings@gupta.test')
                && $mail->envelope()->subject === 'A test of Intro call';
        });

        $this->assertNull($this->owner->fresh()->getAttributes()['email_theme']);
    }

    public function test_a_colour_that_is_not_a_hex_value_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.email-template.update'), ['colours' => ['accent' => 'rebeccapurple']])
            ->assertSessionHasErrors('colours.accent');

        $this->assertNull($this->owner->fresh()->getAttributes()['email_theme']);
    }

    public function test_a_save_cannot_be_redirected_off_the_site(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.email-template.update'), ['continue_to' => 'https://example.com/phish'])
            ->assertSessionHasErrors('continue_to');
    }

    public function test_saving_on_the_way_out_lands_where_the_owner_was_going(): void
    {
        $this->actingAs($this->owner)
            ->post(route('settings.email-template.update'), [
                'heading' => 'Booked',
                'continue_to' => '/settings#email-template',
            ])
            ->assertRedirect('/settings#email-template');
    }

    public function test_the_free_plan_cannot_switch_off_the_powered_by_line(): void
    {
        $this->owner->update(['plan' => Plan::Free]);

        $this->actingAs($this->owner)
            ->post(route('settings.email-template.update'), ['badge' => '0']);

        $this->assertTrue($this->owner->fresh()->email_theme['badge']);

        $this->actingAs($this->owner)
            ->get(route('settings.email-template.preview'))
            ->assertOk()
            ->assertSee('Powered by');
    }

    public function test_the_starter_plan_can_switch_off_the_powered_by_line(): void
    {
        $this->owner->update(['plan' => Plan::Starter]);

        $this->actingAs($this->owner)
            ->post(route('settings.email-template.update'), ['heading' => 'Booked']);

        $this->assertFalse($this->owner->fresh()->email_theme['badge']);

        $this->actingAs($this->owner)
            ->get(route('settings.email-template.preview'))
            ->assertOk()
            ->assertDontSee('Powered by');
    }

    public function test_the_logo_is_only_shown_on_a_plan_that_may_upload_one(): void
    {
        $this->owner->update(['plan' => Plan::Free, 'logo_path' => 'logos/mark.png']);

        $this->actingAs($this->owner)
            ->get(route('settings.email-template.preview'))
            ->assertOk()
            ->assertDontSee('logos/mark.png')
            ->assertSee('Gupta Studio');

        $this->owner->update(['plan' => Plan::Starter]);

        $this->actingAs($this->owner)
            ->get(route('settings.email-template.preview'))
            ->assertOk()
            ->assertSee('logos/mark.png');
    }
}
