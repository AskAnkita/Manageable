<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_registration_screen_can_be_rendered(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account');
    }

    public function test_a_new_user_can_register_and_is_logged_in(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Anki Gupta',
            'email' => 'anki@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'timezone' => 'Asia/Kolkata',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::whereEmail('anki@example.com')->sole();

        $this->assertSame('Anki Gupta', $user->name);
        $this->assertSame('Asia/Kolkata', $user->timezone);
        $this->assertNotSame('correct-horse-battery', $user->password);
    }

    public function test_registration_falls_back_to_utc_when_no_timezone_is_sent(): void
    {
        $this->post(route('register'), [
            'name' => 'No Timezone',
            'email' => 'no-tz@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('UTC', User::whereEmail('no-tz@example.com')->sole()->timezone);
    }

    public function test_registration_accepts_a_browser_timezone_alias(): void
    {
        $this->post(route('register'), [
            'name' => 'Alias Timezone',
            'email' => 'alias-tz@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'timezone' => 'Asia/Calcutta',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('Asia/Calcutta', User::whereEmail('alias-tz@example.com')->sole()->timezone);
    }

    public function test_registration_falls_back_to_utc_when_the_timezone_is_not_recognised(): void
    {
        $this->post(route('register'), [
            'name' => 'Junk Timezone',
            'email' => 'junk-tz@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'timezone' => 'Moon/Base',
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('UTC', User::whereEmail('junk-tz@example.com')->sole()->timezone);
    }

    public function test_registration_requires_a_matching_password_confirmation(): void
    {
        $this->post(route('register'), [
            'name' => 'Mismatch',
            'email' => 'mismatch@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'something-else',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'mismatch@example.com']);
    }

    public function test_registration_rejects_an_email_that_is_already_taken(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register'), [
            'name' => 'Duplicate',
            'email' => 'taken@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(1, User::whereEmail('taken@example.com')->count());
    }

    public function test_an_authenticated_user_cannot_visit_the_registration_screen(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }
}
