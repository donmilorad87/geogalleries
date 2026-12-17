<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function unverified(): User
    {
        return User::factory()->create(['username' => 'drhouse', 'email_verified_at' => null]);
    }

    private function verificationUrl(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->email),
        ]);
    }

    public function test_registering_emails_an_activation_link_and_holds_the_dashboard(): void
    {
        Notification::fake();

        $this->post('/register', [
            'username' => 'dr.who', 'email' => 'who@example.com',
            'password' => 'Secret12!', 'password_confirmation' => 'Secret12!', 'gdpr_terms' => '1', 'gdpr_age' => '1',
        ])->assertRedirect('/dashboard');

        $user = User::firstWhere('username', 'dr.who');
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/dashboard')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk()->assertViewIs('auth.verify-email');
    }

    public function test_the_emailed_link_activates_the_account(): void
    {
        $user = $this->unverified();

        $this->actingAs($user)->get($this->verificationUrl($user))->assertRedirect('/dashboard?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
    }

    public function test_a_tampered_link_is_rejected(): void
    {
        $user = $this->unverified();

        $this->actingAs($user)->get($this->verificationUrl($user, sha1('other@example.com')))->assertForbidden();
        $this->actingAs($user)->get(str_replace('signature=', 'signature=x', $this->verificationUrl($user)))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_the_link_can_be_resent(): void
    {
        Notification::fake();
        $user = $this->unverified();

        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHas('status');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_users_skip_the_notice(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/email/verify')->assertRedirect('/dashboard');
    }
}
