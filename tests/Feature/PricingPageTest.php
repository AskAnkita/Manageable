<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pricing_page_can_be_rendered(): void
    {
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('Free')
            ->assertSee('Starter')
            ->assertSee('per month');
    }

    public function test_the_pricing_page_lists_both_plan_prices(): void
    {
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('$0')
            ->assertSee('$6')
            ->assertSeeText('Or $60 a year — two months free.');
    }

    public function test_the_pricing_page_names_the_services_included_in_every_plan(): void
    {
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSeeText('Google Calendar sync')
            ->assertSeeText('Google Meet link per booking')
            ->assertSeeText('Reminder before the meeting')
            ->assertSeeText('Cancel link for guests')
            ->assertSeeText('Unlimited event types — intro call, review, workshop');
    }

    public function test_the_pricing_page_sends_both_plans_to_registration(): void
    {
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee(route('register'))
            ->assertSeeText('Start free')
            ->assertSeeText('Get Starter');
    }

    public function test_the_landing_page_links_to_pricing(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('pricing'))
            ->assertSeeText('See pricing');
    }

    public function test_a_signed_in_user_still_sees_the_pricing_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('pricing'))
            ->assertOk()
            ->assertSeeText('Most popular');
    }
}
