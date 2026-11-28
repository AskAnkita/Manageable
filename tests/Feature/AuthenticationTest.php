<?php

namespace Tests\Feature;

use App\Models\EventType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_screen_can_be_rendered(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back');
    }

    public function test_a_user_can_log_in_with_the_correct_password(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-horse-battery',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_user_cannot_log_in_with_the_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse-battery']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_a_guest_sees_the_login_and_sign_up_links_on_the_landing_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sign up free')
            ->assertSee(route('login'))
            ->assertSee(route('register'));
    }

    public function test_an_authenticated_user_sees_their_account_menu_on_the_landing_page(): void
    {
        $user = User::factory()->create(['name' => 'Anki Gupta']);
        EventType::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Anki Gupta')
            ->assertSee('AG')
            ->assertSee($user->email)
            ->assertSee(route('dashboard'))
            ->assertSee(route('logout'))
            ->assertDontSee('Sign up free');
    }
}
