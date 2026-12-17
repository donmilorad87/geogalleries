<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\Competition;
use App\Models\GeoGallery;
use App\Models\User;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** geogalleries' personal data is part of the GDPR export and erasure (blazingsun/laravel-gdpr). */
class GdprIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_export_includes_galleries_places_and_votes(): void
    {
        $user = User::factory()->create();
        GeoGallery::factory()->for($user)->withPlace()->create(['title' => 'My river']);
        $competition = Competition::factory()->open()->create();
        $entry = $competition->entries()->create(['geo_gallery_id' => GeoGallery::factory()->published()->create()->id]);
        $entry->votes()->create(['competition_id' => $competition->id, 'user_id' => $user->id]);

        $export = json_encode(Gdpr::export($user));

        $this->assertStringContainsString('My river', $export);
        $this->assertStringContainsString($competition->title, $export);
    }

    public function test_erasure_removes_the_users_galleries_photo_files_and_votes(): void
    {
        $user = User::factory()->create();
        $gallery = GeoGallery::factory()->for($user)->withPlace()->create();
        Storage::disk('public')->put($gallery->storageDirectory().'/photo.webp', 'x');
        $competition = Competition::factory()->open()->create();
        $entry = $competition->entries()->create(['geo_gallery_id' => GeoGallery::factory()->published()->create()->id]);
        $vote = $entry->votes()->create(['competition_id' => $competition->id, 'user_id' => $user->id]);

        Gdpr::erase($user);

        $this->assertModelMissing($gallery);
        $this->assertModelMissing($vote);
        $this->assertNotNull($user->fresh()->anonymised_at); // the row stays anonymised (AccountAnonymiser)
        Storage::disk('public')->assertMissing($gallery->storageDirectory());
    }

    public function test_pages_show_the_cookie_banner_and_privacy_links(): void
    {
        $this->get('/')->assertOk()->assertSee('gdpr-banner', false)->assertSee(route('gdpr.request.create'), false);
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee(route('gdpr.privacy.index'), false);
    }

    public function test_admins_reach_the_gdpr_zone_from_the_admin_portal(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/adminportal')->assertSee(route('gdpr.admin.dashboard'), false);
    }
}
