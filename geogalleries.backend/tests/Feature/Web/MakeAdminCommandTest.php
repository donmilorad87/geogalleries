<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** geogalleries:admin creates an admin portal account; site users are never touched. */
class MakeAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_admin_portal_account(): void
    {
        $this->artisan('geogalleries:admin', ['username' => 'admin', 'email' => 'admin@example.com', '--password' => 'Admin123!'])
            ->assertSuccessful();

        $admin = Admin::firstWhere('username', 'admin');
        $this->assertTrue(Hash::check('Admin123!', $admin->password));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_site_user_with_the_same_name_is_not_affected(): void
    {
        // Someone registered "admin" on the site: the portal account is separate, the site user stays a site user.
        $user = User::factory()->create(['username' => 'admin', 'email' => 'attacker@example.com', 'email_verified_at' => null]);

        $this->artisan('geogalleries:admin', ['username' => 'admin', 'email' => 'owner@example.com', '--password' => 'Admin123!'])
            ->assertSuccessful();

        $this->assertFalse($user->fresh()->is_site);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_refuses_an_existing_admin_username(): void
    {
        Admin::factory()->create(['username' => 'admin']);

        $this->artisan('geogalleries:admin', ['username' => 'admin', 'email' => 'other@example.com', '--password' => 'Admin123!'])
            ->assertFailed();
        $this->assertDatabaseCount('admins', 1);
    }

    public function test_rejects_a_weak_password(): void
    {
        $this->artisan('geogalleries:admin', ['username' => 'admin', 'email' => 'admin@example.com', '--password' => 'weak'])
            ->assertFailed();
        $this->assertDatabaseCount('admins', 0);
    }

    public function test_if_none_creates_the_first_admin_from_the_environment_password_once(): void
    {
        putenv('GEOGALLERIES_ADMIN_PASSWORD=Deploy123!x');
        try {
            $this->artisan('geogalleries:admin', ['username' => 'boss', 'email' => 'boss@example.com', '--if-none' => true])->assertSuccessful();
            $this->artisan('geogalleries:admin', ['username' => 'other', 'email' => 'other@example.com', '--if-none' => true])->assertSuccessful();
        } finally {
            putenv('GEOGALLERIES_ADMIN_PASSWORD');
        }

        $this->assertSame(['boss'], Admin::pluck('username')->all()); // the deploy runs it every time: only the first
        $this->assertTrue(Hash::check('Deploy123!x', Admin::firstWhere('username', 'boss')->password));
    }
}
