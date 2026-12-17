<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\GeoGallery;
use App\Models\User;
use BlazingSun\Gdpr\Facades\Gdpr;
use BlazingSun\Gdpr\Models\Acceptance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * The admin portal has its own accounts (admins table, guard "admin") and login. The site's own content belongs to
 * the "Geo Galleries" site account (users.is_site), which nobody signs in to: admins use the owner forms as that account.
 */
class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_site_users_are_sent_to_the_admin_login(): void
    {
        $this->get('/adminportal')->assertRedirect(route('admin.login'));
        $this->get('/adminportal/users')->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get('/adminportal')->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertSee(__('Admin'))->assertSee('name="login"', false);
    }

    public function test_an_admin_logs_in_with_username_or_email_and_out_again(): void
    {
        Admin::factory()->create(['username' => 'boss', 'email' => 'boss@example.com']);

        $this->post(route('admin.login.store'), ['login' => 'boss', 'password' => 'Password1!'])->assertRedirect(route('admin.index'));
        $this->assertAuthenticated('admin');
        $this->assertGuest('web'); // an admin login is not a site login
        $this->get('/adminportal')->assertOk();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
        $this->post(route('admin.login.store'), ['login' => 'boss@example.com', 'password' => 'Password1!'])->assertRedirect(route('admin.index'));
    }

    public function test_the_gdpr_admin_is_part_of_the_admin_portal(): void
    {
        $this->actingAs(User::factory()->create())->get(route('gdpr.admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->actingAs(Admin::factory()->create(), 'admin')->get(route('gdpr.admin.dashboard'))->assertOk()->assertSee('admin-nav__link', false);
    }

    public function test_wrong_passwords_and_site_user_accounts_cannot_log_in_to_the_portal(): void
    {
        Admin::factory()->create(['username' => 'boss']);
        User::factory()->create(['username' => 'visitor']);

        $this->post(route('admin.login.store'), ['login' => 'boss', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post(route('admin.login.store'), ['login' => 'visitor', 'password' => 'Password1!'])->assertSessionHasErrors('login');
        $this->assertGuest('admin');
    }

    public function test_admin_accounts_cannot_log_in_to_the_site_and_the_site_account_cannot_log_in_at_all(): void
    {
        Admin::factory()->create(['username' => 'boss']);
        User::factory()->site()->create(['username' => 'geogalleries']);

        $this->post(route('login'), ['login' => 'boss', 'password' => 'Password1!'])->assertSessionHasErrors('login');
        $this->post(route('login'), ['login' => 'geogalleries', 'password' => 'Password1!'])->assertSessionHasErrors('login');
        $this->assertGuest('web');
    }

    public function test_an_admin_creates_a_gallery_as_the_site_account_and_it_is_published_by_geo_galleries(): void
    {
        $site = User::factory()->site()->create();
        Admin::factory()->create(['username' => 'boss']);
        // A real sign-in, not actingAs(): the default guard stays "web", as in the browser.
        $this->post(route('admin.login.store'), ['login' => 'boss', 'password' => 'Password1!']);

        $this->get(route('galleries.create'))->assertOk()->assertDontSee('name="accept_terms"', false);
        $this->post(route('galleries.store'), ['title' => 'Rtanj', 'description' => 'A mountain.', 'scene' => 'mountain'])
            ->assertRedirect();

        $gallery = GeoGallery::where('title', 'Rtanj')->firstOrFail();
        $this->assertTrue($gallery->user->is($site));
        $this->assertSame(__('Geo Galleries'), $gallery->authorName());
        $this->assertFalse(session()->has(Auth::guard('web')->getName())); // acting as the site account never signs anybody in
        // The site does not accept its own terms: no consent record is made up for it.
        $this->assertSame(0, Acceptance::where('user_id', $site->id)->count());
    }

    public function test_the_site_account_is_created_when_none_exists_and_is_reused(): void
    {
        $this->assertSame(0, User::where('is_site', true)->count());

        $site = User::siteAccount();

        $this->assertTrue($site->is_site);
        $this->assertTrue($site->hasVerifiedEmail());
        $this->assertTrue(User::siteAccount()->is($site));
    }

    public function test_the_site_account_is_never_blocked_deleted_or_erased_as_inactive(): void
    {
        $site = User::factory()->site()->create();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->post(route('admin.users.block', $site))->assertStatus(422);
        $this->delete(route('admin.users.destroy', $site))->assertStatus(422);
        $this->assertNull($site->fresh()->blocked_at);
        $this->assertTrue(Gdpr::isAdmin($site)); // the package's retention and self-delete skip administrators
    }

    public function test_admins_manage_admin_accounts_but_never_remove_themselves(): void
    {
        $me = Admin::factory()->create(['username' => 'boss']);
        $this->actingAs($me, 'admin');

        $this->get(route('admin.admins.index'))->assertOk()->assertSee('boss');
        $this->post(route('admin.admins.store'), ['username' => 'helper', 'email' => 'helper@example.com', 'password' => 'Str0ng!Pass', 'password_confirmation' => 'Str0ng!Pass'])
            ->assertRedirect(route('admin.admins.index'));
        $helper = Admin::where('username', 'helper')->firstOrFail();

        $this->delete(route('admin.admins.destroy', $me))->assertStatus(422);
        $this->delete(route('admin.admins.destroy', $helper))->assertRedirect(route('admin.admins.index'));
        $this->assertNull($helper->fresh());
    }
}
