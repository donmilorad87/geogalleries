<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\GeoGallery;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_users_cannot_create_galleries(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get('/galleries/create')->assertRedirect('/email/verify');
    }

    public function test_an_admin_translation_of_the_terms_line_is_shown_as_text_not_html(): void
    {
        $key = 'I accept the :terms and confirm that I took the photos I upload or have the right to publish them.';
        Translation::create(['locale' => 'en', 'group' => '*', 'key' => $key, 'key_hash' => sha1($key), 'value' => '<script>alert(1)</script> :terms']);
        Cache::flush();

        $this->actingAs(User::factory()->create())->get('/galleries/create')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('rel="noopener">', false);
    }

    public function test_creating_a_gallery_makes_a_draft_with_a_stable_slug(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/galleries', ['title' => 'Reka Visočica', 'description' => 'Canyon', 'accept_terms' => '1']);

        $gallery = GeoGallery::firstOrFail();
        $response->assertRedirect(route('galleries.edit', $gallery));
        $this->assertSame(GeoGallery::STATUS_DRAFT, $gallery->status);
        $this->assertSame($user->id, $gallery->user_id);
        $this->assertSame('reka-visocica-'.$gallery->id, $gallery->slug);

        $this->actingAs($user)->put(route('galleries.update', $gallery), ['title' => 'Renamed', 'description' => '']);
        $this->assertSame('reka-visocica-'.$gallery->id, $gallery->fresh()->slug);
        $this->assertSame('Renamed', $gallery->fresh()->title);
    }

    public function test_a_gallery_has_a_landscape_scene_for_its_place_strip(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/galleries', ['title' => 'Midžor', 'scene' => 'mountain', 'accept_terms' => '1']);
        $gallery = GeoGallery::sole();
        $this->assertSame('mountain', $gallery->scene);

        $this->actingAs($user)->put(route('galleries.update', $gallery), ['title' => 'Midžor', 'scene' => 'forest']);
        $this->assertSame('forest', $gallery->fresh()->scene);

        $this->actingAs($user)->put(route('galleries.update', $gallery), ['title' => 'Midžor', 'scene' => 'volcano'])
            ->assertSessionHasErrors('scene');
        $this->assertSame('forest', $gallery->fresh()->scene);
    }

    public function test_scene_defaults_to_river(): void
    {
        $this->actingAs(User::factory()->create())->post('/galleries', ['title' => 'Untitled', 'accept_terms' => '1']);

        $this->assertSame('river', GeoGallery::sole()->scene);
    }

    public function test_a_user_can_have_at_most_20_unpublished_galleries(): void
    {
        $user = User::factory()->create();
        GeoGallery::factory()->for($user)->count(20)->create();

        $this->actingAs($user)->post('/galleries', ['title' => 'One too many', 'accept_terms' => '1'])->assertSessionHasErrors('title');
        $this->assertSame(20, $user->galleries()->count());
    }

    public function test_title_is_required_and_bounded(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/galleries', ['title' => ''])->assertSessionHasErrors('title');
        $this->actingAs($user)->post('/galleries', ['title' => str_repeat('a', 121)])->assertSessionHasErrors('title');
        $this->assertDatabaseCount('geo_galleries', 0);
    }

    public function test_a_gallery_needs_a_place_with_photos_before_it_can_be_submitted(): void
    {
        $user = User::factory()->create();
        $empty = GeoGallery::factory()->for($user)->create();
        $placeWithoutPhotos = GeoGallery::factory()->for($user)->withPlace(images: 0)->create();
        $ready = GeoGallery::factory()->for($user)->withPlace()->create();

        $this->actingAs($user)->post(route('galleries.submit', $empty))->assertSessionHasErrors('places');
        $this->actingAs($user)->post(route('galleries.submit', $placeWithoutPhotos))->assertSessionHasErrors('places');
        $this->actingAs($user)->post(route('galleries.submit', $ready))->assertSessionHasNoErrors();

        $this->assertSame(GeoGallery::STATUS_DRAFT, $empty->fresh()->status);
        $this->assertSame(GeoGallery::STATUS_PENDING, $ready->fresh()->status);
    }

    public function test_only_published_galleries_are_public(): void
    {
        $owner = User::factory()->create();
        $pending = GeoGallery::factory()->for($owner)->pending()->withPlace()->create();
        $published = GeoGallery::factory()->published()->withPlace()->create();

        $this->get(route('galleries.show', $published))->assertOk()->assertViewIs('galleries.show');
        $this->get(route('galleries.show', $pending))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('galleries.show', $pending))->assertNotFound();
        $this->actingAs($owner)->get(route('galleries.show', $pending))->assertOk();
        $this->actingAs(Admin::factory()->create(), 'admin')->get(route('galleries.show', $pending))->assertOk();
    }

    public function test_the_gallery_page_starts_the_viewer_on_this_gallery_among_all_published_ones(): void
    {
        $first = GeoGallery::factory()->published()->withPlace()->create(['title' => 'First']);
        $second = GeoGallery::factory()->published()->withPlace()->create(['title' => 'Second']);
        GeoGallery::factory()->withPlace()->create(['title' => 'Draft']);

        $this->get(route('galleries.show', $first))->assertOk()
            ->assertViewHas('viewer', function (array $viewer) use ($first) {
                $titles = array_column($viewer['galleries'], 'title');
                $current = $viewer['galleries'][$viewer['start']];

                return $titles === ['Second', 'First'] // newest first, as on the home page; drafts excluded
                    && $current['slug'] === $first->slug
                    && isset($current['data']['places'], $current['url']); // the current gallery is embedded
            });
    }

    public function test_the_gallery_page_embeds_only_the_page_of_galleries_that_holds_this_one(): void
    {
        $galleries = collect(range(1, 30))->map(fn ($n) => GeoGallery::factory()->published()->create(['title' => "G{$n}"]));
        $target = $galleries[9]; // G10: newest first it is #21 of 30 → page 2 of 3, 9th on that page

        $this->get(route('galleries.show', $target))->assertOk()
            ->assertViewHas('viewer', fn (array $viewer) => count($viewer['galleries']) === 12
                && $viewer['galleries'][$viewer['start']]['slug'] === $target->slug
                && $viewer['start'] === 8
                && $viewer['paging'] === ['page' => 2, 'last_page' => 3, 'total' => 30, 'per_page' => 12, 'api' => route('api.galleries.index')]);
    }

    public function test_an_owner_previewing_a_draft_sees_it_in_the_viewer(): void
    {
        $owner = User::factory()->create();
        $draft = GeoGallery::factory()->for($owner)->withPlace()->create(['title' => 'Draft']);
        GeoGallery::factory()->published()->withPlace()->create();

        $this->actingAs($owner)->get(route('galleries.show', $draft))
            ->assertViewHas('viewer', fn (array $viewer) => $viewer['galleries'][$viewer['start']]['slug'] === $draft->slug);
    }

    public function test_others_cannot_edit_or_delete_a_gallery(): void
    {
        $gallery = GeoGallery::factory()->published()->create(['title' => 'Original']);
        $intruder = User::factory()->create();

        // 404, not 403: strangers cannot probe which (draft) galleries exist.
        $this->actingAs($intruder)->get(route('galleries.edit', $gallery))->assertNotFound();
        $this->actingAs($intruder)->put(route('galleries.update', $gallery), ['title' => 'Hacked'])->assertNotFound();
        $this->actingAs($intruder)->delete(route('galleries.destroy', $gallery))->assertNotFound();
        $this->assertSame('Original', $gallery->fresh()->title);
    }

    public function test_editing_a_published_gallery_sends_it_back_for_review(): void
    {
        $user = User::factory()->create();
        $gallery = GeoGallery::factory()->for($user)->published()->withPlace()->create();

        $this->actingAs($user)->put(route('galleries.update', $gallery), ['title' => 'New title']);

        $this->assertSame(GeoGallery::STATUS_PENDING, $gallery->fresh()->status);
    }

    public function test_a_rejected_gallery_stays_rejected_until_resubmitted(): void
    {
        $user = User::factory()->create();
        $gallery = GeoGallery::factory()->for($user)->state(['status' => GeoGallery::STATUS_REJECTED])->create();

        $this->actingAs($user)->put(route('galleries.update', $gallery), ['title' => 'Fixed']);
        $this->assertSame(GeoGallery::STATUS_REJECTED, $gallery->fresh()->status);

        $this->actingAs($user)->post(route('galleries.submit', $gallery))->assertSessionHasErrors('places'); // still empty
        $this->assertSame(GeoGallery::STATUS_REJECTED, $gallery->fresh()->status);
    }

    public function test_photo_files_survive_when_a_delete_is_rolled_back(): void
    {
        $gallery = GeoGallery::factory()->withPlace()->create();
        Storage::disk('public')->put($gallery->storageDirectory().'/photo.webp', 'x');

        try {
            DB::transaction(function () use ($gallery) {
                $gallery->delete();
                throw new \RuntimeException('a later step fails');
            });
        } catch (\RuntimeException) {
        }

        $this->assertModelExists($gallery);
        Storage::disk('public')->assertExists($gallery->storageDirectory().'/photo.webp');
    }

    public function test_deleting_a_gallery_removes_its_places_and_photo_files(): void
    {
        $user = User::factory()->create();
        $gallery = GeoGallery::factory()->for($user)->withPlace()->create();
        \Storage::disk('public')->put($gallery->storageDirectory().'/photo.webp', 'x');

        $this->actingAs($user)->delete(route('galleries.destroy', $gallery))->assertRedirect('/dashboard');

        $this->assertDatabaseCount('geo_galleries', 0);
        $this->assertDatabaseCount('places', 0);
        $this->assertDatabaseCount('place_images', 0);
        \Storage::disk('public')->assertMissing($gallery->storageDirectory());
    }
}
