<?php

namespace Tests\Feature\Web;

use App\Models\User;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'username' => 'dr.who',
            'email' => 'who@example.com',
            'password' => 'Secret12!',
            'password_confirmation' => 'Secret12!',
            'gdpr_terms' => '1',
            'gdpr_age' => '1',
        ];
    }

    public function test_form_renders(): void
    {
        $this->get('/register')->assertOk()->assertViewIs('auth.register');
    }

    public function test_registering_creates_the_user_and_logs_in(): void
    {
        $this->post('/register', $this->form())->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs(User::where('username', 'dr.who')->firstOrFail());
    }

    public function test_terms_and_age_must_be_accepted_and_are_recorded(): void
    {
        $this->post('/register', $this->form(['gdpr_terms' => null]))->assertSessionHasErrors('gdpr_terms');
        $this->post('/register', $this->form(['gdpr_age' => null]))->assertSessionHasErrors('gdpr_age');
        $this->assertGuest();

        $this->post('/register', $this->form(['gdpr_marketing' => '1']))->assertRedirect('/dashboard');
        $user = User::where('username', 'dr.who')->firstOrFail();
        $this->assertTrue((bool) $user->marketing_opt_in);
        $this->assertSame(3, \DB::table('gdpr_acceptances')->where('user_id', $user->id)->count()); // terms, privacy, age
    }

    public function test_no_account_is_left_behind_when_recording_consent_fails(): void
    {
        Gdpr::partialMock()->shouldReceive('recordRegistration')->andThrow(new \RuntimeException('db down'));

        $this->withoutExceptionHandling();
        try {
            $this->post('/register', $this->form());
        } catch (\RuntimeException) {
        }

        $this->assertDatabaseMissing('users', ['username' => 'dr.who']);
    }

    public function test_a_mail_outage_does_not_break_registration(): void
    {
        Event::listen(Registered::class, fn () => throw new \RuntimeException('SMTP down'));

        $this->post('/register', $this->form())->assertRedirect('/dashboard');

        $this->assertAuthenticated(); // the "resend activation link" page lets them try again later
    }

    public function test_password_must_be_strong_and_confirmed(): void
    {
        $this->post('/register', $this->form(['password' => 'weak', 'password_confirmation' => 'weak']))
            ->assertSessionHasErrors('password');
        $this->post('/register', $this->form(['password_confirmation' => 'Different12!']))
            ->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_username_must_be_url_safe(): void
    {
        foreach (['ab', 'has space', 'émile', 'a/b', str_repeat('a', 33)] as $username) {
            $this->post('/register', $this->form(['username' => $username]))->assertSessionHasErrors('username');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_username_and_email_must_be_unique_ignoring_case(): void
    {
        User::factory()->create(['username' => 'dr.who', 'email' => 'who@example.com']);

        $this->post('/register', $this->form(['username' => 'DR.WHO', 'email' => 'new@example.com']))
            ->assertSessionHasErrors('username');
        $this->post('/register', $this->form(['username' => 'other', 'email' => 'WHO@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_logged_in_users_cannot_register_again(): void
    {
        $this->actingAs(User::factory()->create())->get('/register')->assertRedirect('/dashboard');
    }
}
