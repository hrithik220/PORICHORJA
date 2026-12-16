<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Authentication and role-based access control.
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_is_reachable(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_users_can_authenticate_with_valid_credentials(): void
    {
        $user = $this->makeUser(User::ROLE_OPERATOR, $this->makeClinic(), [
            'email' => 'operator@test.local',
        ]);

        $response = $this->post('/login', [
            'email' => 'operator@test.local',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_users_cannot_authenticate_with_wrong_password(): void
    {
        $this->makeUser(User::ROLE_OPERATOR, $this->makeClinic(), [
            'email' => 'operator@test.local',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'operator@test.local',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_users_cannot_sign_in(): void
    {
        $this->makeUser(User::ROLE_OPERATOR, $this->makeClinic(), [
            'email' => 'operator@test.local',
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'operator@test.local',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_users_can_sign_out(): void
    {
        $user = $this->makeUser(User::ROLE_PATIENT);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_authenticated_users_reach_the_dashboard(): void
    {
        $user = $this->makeUser(User::ROLE_PATIENT);

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_locale_can_be_switched(): void
    {
        $user = $this->makeUser(User::ROLE_PATIENT);

        $response = $this->actingAs($user)->post('/locale', ['locale' => 'bn']);

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'bn');
        $this->assertSame('bn', $user->fresh()->locale);
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $user = $this->makeUser(User::ROLE_PATIENT);

        $this->actingAs($user)
            ->post('/locale', ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }
}
