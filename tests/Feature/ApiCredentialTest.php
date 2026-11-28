<?php

namespace Tests\Feature;

use App\Enums\Plan;
use App\Models\ApiCredential;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiCredentialTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['plan' => Plan::Starter]);
    }

    public function test_a_guest_cannot_reach_the_developers_page(): void
    {
        $this->get(route('api-credentials.index'))->assertRedirect(route('login'));
    }

    public function test_an_owner_can_issue_a_credential(): void
    {
        $response = $this->actingAs($this->owner)
            ->post(route('api-credentials.store'), ['name' => 'Our marketing site'])
            ->assertRedirect(route('api-credentials.index'));

        $this->assertDatabaseHas('api_credentials', [
            'user_id' => $this->owner->id,
            'name' => 'Our marketing site',
        ]);

        $response->assertSessionHas('newSecret');
        $response->assertSessionHas('newClientId');
    }

    public function test_the_secret_is_stored_hashed_and_shown_only_once(): void
    {
        $response = $this->actingAs($this->owner)
            ->post(route('api-credentials.store'), ['name' => 'Our marketing site']);

        $secret = $response->getSession()->get('newSecret');
        $credential = ApiCredential::firstOrFail();

        $this->assertStringStartsWith(ApiCredential::SECRET_PREFIX, $secret);
        $this->assertNotSame($secret, $credential->secret_hash);
        $this->assertTrue(Hash::check($secret, $credential->secret_hash));

        // The redirect lands on the page once and prints it...
        $this->actingAs($this->owner)
            ->get(route('api-credentials.index'))
            ->assertOk()
            ->assertSee($secret);

        // ...and on any later visit, with the flash consumed, it is gone for good.
        $this->actingAs($this->owner)
            ->get(route('api-credentials.index'))
            ->assertOk()
            ->assertDontSee($secret);
    }

    public function test_the_client_id_is_shown_on_the_page(): void
    {
        $credential = ApiCredential::factory()->for($this->owner)->create(['name' => 'Partner site']);

        $this->actingAs($this->owner)
            ->get(route('api-credentials.index'))
            ->assertOk()
            ->assertSee('Partner site')
            ->assertSee($credential->client_id);
    }

    public function test_a_credential_needs_a_name(): void
    {
        $this->actingAs($this->owner)
            ->post(route('api-credentials.store'), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, ApiCredential::count());
    }

    public function test_an_owner_can_revoke_a_credential(): void
    {
        $credential = ApiCredential::factory()->for($this->owner)->create();

        $this->actingAs($this->owner)
            ->delete(route('api-credentials.destroy', $credential))
            ->assertRedirect(route('api-credentials.index'));

        $this->assertNotNull($credential->fresh()->revoked_at);
    }

    public function test_another_owners_credential_cannot_be_revoked(): void
    {
        $theirs = ApiCredential::factory()->create();

        $this->actingAs($this->owner)
            ->delete(route('api-credentials.destroy', $theirs))
            ->assertNotFound();

        $this->assertNull($theirs->fresh()->revoked_at);
    }

    public function test_an_owner_never_sees_another_owners_credentials(): void
    {
        $theirs = ApiCredential::factory()->create(['name' => 'Not mine']);

        $this->actingAs($this->owner)
            ->get(route('api-credentials.index'))
            ->assertOk()
            ->assertDontSee('Not mine')
            ->assertDontSee($theirs->client_id);
    }

    public function test_the_free_plan_stops_at_one_live_credential(): void
    {
        $free = User::factory()->create(['plan' => Plan::Free]);
        ApiCredential::factory()->for($free)->create();

        $this->actingAs($free)
            ->post(route('api-credentials.store'), ['name' => 'Second key'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, $free->apiCredentials()->count());
    }

    public function test_revoking_frees_a_slot_on_the_plan(): void
    {
        $free = User::factory()->create(['plan' => Plan::Free]);
        ApiCredential::factory()->for($free)->revoked()->create();

        $this->actingAs($free)
            ->post(route('api-credentials.store'), ['name' => 'Replacement key'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $free->apiCredentials()->active()->count());
    }
}
