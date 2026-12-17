<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\GeoGallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGalleriesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::factory()->create(['username' => 'boss']);
    }

    public function test_galleries_made_by_an_admin_are_by_geo_galleries(): void
    {
        $gallery = GeoGallery::factory()->published()->for(User::siteAccount())->withPlace()->create(['title' => 'Official']);

        $this->getJson(route('api.galleries.show', $gallery))->assertJsonPath('author', 'Geo Galleries');
        $this->get('/')->assertSee('by Geo Galleries')->assertDontSee('by boss');
    }

    public function test_an_admin_publishes_their_own_gallery_without_review(): void
    {
        $gallery = GeoGallery::factory()->for(User::siteAccount())->withPlace()->create(['status' => GeoGallery::STATUS_DRAFT]);

        $this->actingAs($this->admin, 'admin')->post(route('galleries.submit', $gallery))->assertRedirect();

        $this->assertSame(GeoGallery::STATUS_PUBLISHED, $gallery->fresh()->status);
    }

    public function test_an_admin_edits_anyones_gallery_and_it_stays_published(): void
    {
        $gallery = GeoGallery::factory()->published()->withPlace()->create(['title' => 'User work']);

        $this->actingAs($this->admin, 'admin')->get(route('galleries.edit', $gallery))->assertOk();
        $this->actingAs($this->admin, 'admin')->put(route('galleries.update', $gallery), ['title' => 'Fixed title', 'description' => 'Corrected by the admin.', 'scene' => 'river'])
            ->assertRedirect();

        $this->assertSame('Fixed title', $gallery->fresh()->title);
        $this->assertSame(GeoGallery::STATUS_PUBLISHED, $gallery->fresh()->status);
        $this->assertSame($gallery->user_id, $gallery->fresh()->user_id, 'the owner does not change');
    }

    public function test_admin_lists_every_gallery_with_status_filter_and_search(): void
    {
        GeoGallery::factory()->create(['title' => 'Alpha river']);
        GeoGallery::factory()->pending()->create(['title' => 'Beta lake']);
        GeoGallery::factory()->create(['title' => 'Gamma draft', 'status' => GeoGallery::STATUS_DRAFT]);

        $this->actingAs($this->admin, 'admin')->get(route('admin.galleries.index'))->assertOk()
            ->assertSee('Alpha river')->assertSee('Beta lake')->assertSee('Gamma draft');
        $this->actingAs($this->admin, 'admin')->get(route('admin.galleries.index', ['status' => 'pending']))
            ->assertSee('Beta lake')->assertDontSee('Alpha river');
        $this->actingAs($this->admin, 'admin')->get(route('admin.galleries.index', ['q' => 'gamma']))
            ->assertSee('Gamma draft')->assertDontSee('Beta lake');
        $this->actingAs($this->admin, 'admin')->get(route('admin.galleries.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
    }

    public function test_non_admins_cannot_list_galleries(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.galleries.index'))->assertRedirect(route('admin.login'));
    }
}
