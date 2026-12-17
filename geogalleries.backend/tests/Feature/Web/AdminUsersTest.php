<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\GeoGallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::factory()->create(['username' => 'boss']);
    }

    public function test_admin_lists_and_searches_users(): void
    {
        User::factory()->create(['username' => 'ana', 'email' => 'ana@example.com']);
        User::factory()->unverified()->create(['username' => 'marko']);
        $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertRedirect(route('admin.login'));

        $this->actingAs($this->admin, 'admin')->get(route('admin.users.index'))->assertOk()->assertSee('ana')->assertSee('marko');
        $this->actingAs($this->admin, 'admin')->get(route('admin.users.index', ['q' => 'ana@']))->assertSee('ana')->assertDontSee('marko');
        $this->actingAs($this->admin, 'admin')->get(route('admin.users.index', ['filter' => 'unverified']))->assertSee('marko')->assertDontSee('ana@example.com');
    }

    public function test_admin_sees_a_users_details_and_galleries(): void
    {
        $user = User::factory()->create(['username' => 'ana']);
        GeoGallery::factory()->for($user)->create(['title' => 'Ana river']);

        $this->actingAs($this->admin, 'admin')->get(route('admin.users.show', $user))->assertOk()->assertSee('ana')->assertSee('Ana river');
    }

    public function test_a_blocked_user_cannot_log_in_is_logged_out_and_their_galleries_are_hidden(): void
    {
        $user = User::factory()->create(['username' => 'ana']);
        $gallery = GeoGallery::factory()->published()->for($user)->withPlace()->create(['title' => 'Ana river']);

        $this->actingAs($this->admin, 'admin')->post(route('admin.users.block', $user))->assertRedirect();
        $this->assertNotNull($user->fresh()->blocked_at);

        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['login' => 'ana', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
        Auth::guard('admin')->logout(); // a visitor: a signed-in admin may still preview hidden galleries
        $this->get('/')->assertDontSee('Ana river');
        $this->get(route('galleries.show', $gallery))->assertNotFound();

        $this->actingAs($this->admin, 'admin')->delete(route('admin.users.block', $user))->assertRedirect();
        $this->assertNull($user->fresh()->blocked_at);
        $this->get(route('galleries.show', $gallery))->assertOk();
    }

    public function test_admin_deletes_a_user_with_their_galleries(): void
    {
        $user = User::factory()->create();
        $gallery = GeoGallery::factory()->for($user)->create();

        $this->actingAs($this->admin, 'admin')->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));

        $this->assertNotNull($user->fresh()->anonymised_at); // kept as an anonymised row (AccountAnonymiser)
        $this->assertModelMissing($gallery);
    }

    public function test_actions_need_a_post_with_csrf_style_methods_not_get(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin, 'admin')->get(route('admin.users.show', $user).'/block')->assertStatus(405);
    }
}
