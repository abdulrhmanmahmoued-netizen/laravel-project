<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertRedirect();
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertStatus(429);
    }

    public function test_user_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_is_redirected_to_dashboard_after_login(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_registering_with_an_existing_email_returns_a_validation_error_not_a_500(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'username' => 'newperson', 'email' => 'taken@example.com', 'password' => 'secret-pass-1',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_creates_a_normal_user_even_if_role_is_posted(): void
    {
        $this->post('/register', [
            'username' => 'newperson', 'email' => 'new@example.com', 'password' => 'secret-pass-1', 'role' => 'admin',
        ])->assertRedirect('/login');

        $this->assertSame('user', User::where('email', 'new@example.com')->value('role'));
    }
}
