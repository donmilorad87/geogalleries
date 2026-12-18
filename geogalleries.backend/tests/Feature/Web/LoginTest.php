<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['username' => 'drhouse', 'email' => 'house@example.com']);
    }

    public function test_form_renders(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login');
    }

    public function test_login_with_username(): void
    {
        $this->post('/login', ['login' => 'drhouse', 'password' => 'Password1!'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_login_with_email(): void
    {
        $this->post('/login', ['login' => 'house@example.com', 'password' => 'Password1!'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_wrong_password_is_rejected_without_saying_which_part_was_wrong(): void
    {
        $this->from('/login')->post('/login', ['login' => 'drhouse', 'password' => 'Wrong1!'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => __('auth.failed')]);
        $this->assertGuest();
    }

    public function test_login_returns_to_the_page_that_required_it(): void
    {
        $this->get('/dashboard');
        $this->post('/login', ['login' => 'drhouse', 'password' => 'Password1!'])->assertRedirect('/dashboard');
    }

    public function test_login_attempts_are_limited_per_account(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post('/login', ['login' => 'drhouse', 'password' => 'Wrong1!']);
        }
        $this->post('/login', ['login' => 'drhouse', 'password' => 'Password1!'])->assertStatus(429);
        // Another account from the same IP is not locked out.
        $this->post('/login', ['login' => 'house@example.com', 'password' => 'Password1!'])->assertRedirect('/dashboard');
    }

    public function test_one_ip_cannot_spray_passwords_across_many_accounts(): void
    {
        foreach (range(1, 30) as $n) {
            $this->post('/login', ['login' => "someone{$n}", 'password' => 'Guess1!']);
        }
        $this->post('/login', ['login' => 'drhouse', 'password' => 'Password1!'])->assertStatus(429);
    }

    public function test_one_account_is_capped_across_many_ips(): void
    {
        // 10/min per account + IP alone would let 100 IPs try 1000 passwords a minute on one (admin) account.
        foreach (range(1, 100) as $n) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.{$n}.1"])
                ->post('/login', ['login' => 'drhouse', 'password' => 'Wrong1!']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->post('/login', ['login' => 'DrHouse', 'password' => 'Password1!'])->assertStatus(429);
    }

    public function test_a_non_string_login_is_a_validation_error_not_a_crash(): void
    {
        $this->post('/login', ['login' => ['x'], 'password' => 'x'])->assertSessionHasErrors('login');
    }

    public function test_logout(): void
    {
        $this->actingAs($this->user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
