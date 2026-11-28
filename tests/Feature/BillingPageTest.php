<?php

namespace Tests\Feature;

use App\Enums\Plan;
use App\Models\ApiCredential;
use App\Models\Booking;
use App\Models\EventType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-11-11 09:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('billing.index'))->assertRedirect(route('login'));
    }

    public function test_a_new_account_is_shown_as_being_on_the_free_plan(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('billing.index'))
            ->assertOk()
            ->assertViewHas('plan', Plan::Free)
            ->assertSeeText('Free')
            ->assertSeeText('$0 forever');
    }

    public function test_the_starter_plan_shows_its_monthly_price(): void
    {
        $user = User::factory()->create(['plan' => Plan::Starter]);

        $this->actingAs($user)
            ->get(route('billing.index'))
            ->assertOk()
            ->assertSeeText('$6 per month');
    }

    public function test_usage_is_counted_against_the_plans_limits(): void
    {
        $user = User::factory()->create(['plan' => Plan::Free]);
        EventType::factory()->for($user)->create();
        ApiCredential::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('billing.index'))
            ->assertOk()
            ->assertViewHas('usage', function (array $usage): bool {
                $byLabel = collect($usage)->keyBy('label');

                return $byLabel['Event types']['used'] === 1
                    && $byLabel['Event types']['limit'] === 1
                    && $byLabel['API credentials']['used'] === 1
                    && $byLabel['API credentials']['limit'] === 1;
            });
    }

    public function test_revoked_credentials_do_not_count_towards_the_limit(): void
    {
        $user = User::factory()->create();
        ApiCredential::factory()->for($user)->revoked()->create();

        $this->actingAs($user)
            ->get(route('billing.index'))
            ->assertOk()
            ->assertViewHas('usage', fn (array $usage): bool => collect($usage)
                ->firstWhere('label', 'API credentials')['used'] === 0);
    }

    public function test_bookings_this_month_are_counted(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $eventType = EventType::factory()->for($user)->create();

        foreach (['2026-11-03 09:00:00', '2026-11-20 09:00:00', '2026-10-20 09:00:00'] as $start) {
            Booking::factory()
                ->for($eventType)
                ->startingAt(CarbonImmutable::parse($start, 'UTC'))
                ->create(['user_id' => $user->id]);
        }

        $this->actingAs($user)
            ->get(route('billing.index'))
            ->assertOk()
            ->assertViewHas('usage', fn (array $usage): bool => collect($usage)
                ->firstWhere('label', 'Bookings this month')['used'] === 2);
    }

    public function test_the_six_month_volume_chart_covers_the_last_six_months(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);

        $this->actingAs($user)
            ->get(route('billing.index'))
            ->assertOk()
            ->assertViewHas('monthlyVolume', fn (array $months): bool => count($months) === 6
                && $months[5]['label'] === 'Nov'
                && $months[0]['label'] === 'Jun');
    }

    public function test_the_page_is_plain_that_card_payments_are_not_live_yet(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('billing.index'))
            ->assertOk()
            ->assertSeeText('Card payments are not switched on yet')
            ->assertSeeText('No invoices yet.');
    }

    public function test_another_owners_usage_is_never_counted(): void
    {
        $user = User::factory()->create();
        EventType::factory()->count(3)->create();

        $this->actingAs($user)
            ->get(route('billing.index'))
            ->assertOk()
            ->assertViewHas('usage', fn (array $usage): bool => collect($usage)
                ->firstWhere('label', 'Event types')['used'] === 0);
    }
}
