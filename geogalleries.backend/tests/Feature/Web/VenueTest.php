<?php

namespace Tests\Feature\Web;

use App\Models\GeoGallery;
use App\Models\Setting;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Restaurants and places to stay: added by gallery owners, linked to their galleries, approved by an admin. */
class VenueTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $overrides = []): array
    {
        return array_merge(['type' => 'restaurant', 'name' => 'Kafana Uvac', 'address' => 'Sjenica', 'latitude' => 43.3, 'longitude' => 19.9,
            'phone' => '+381 20 123 456', 'website' => 'https://kafana.example'], $overrides);
    }

    public function test_owner_adds_a_venue_linked_to_their_gallery_and_it_waits_for_review(): void
    {
        $owner = User::factory()->create();
        $gallery = GeoGallery::factory()->for($owner)->published()->withPlace()->create();

        $this->actingAs($owner)->post(route('venues.store'), $this->form(['galleries' => [$gallery->id], 'image' => UploadedFile::fake()->image('k.jpg', 800, 600)]))
            ->assertRedirect(route('dashboard'));

        $venue = Venue::sole();
        $this->assertSame(GeoGallery::STATUS_PENDING, $venue->status);
        $this->assertSame([$gallery->id], $venue->galleries()->pluck('geo_galleries.id')->all());
        Storage::disk('public')->assertExists($venue->thumb_path);
        $this->assertSame([], Storage::disk('local')->allFiles($venue->storageDirectory())); // no unused full-size original kept
        $this->getJson(route('api.galleries.show', $gallery))->assertJsonCount(0, 'venues'); // not approved yet
        $this->actingAs($owner)->get(route('dashboard'))->assertSee('Kafana Uvac');
    }

    public function test_users_without_a_gallery_cannot_add_venues_and_cannot_link_foreign_galleries(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->get(route('venues.create'))->assertForbidden();
        $this->actingAs($owner)->post(route('venues.store'), $this->form())->assertForbidden();

        GeoGallery::factory()->for($owner)->create();
        $foreign = GeoGallery::factory()->published()->create();
        $this->actingAs($owner)->post(route('venues.store'), $this->form(['galleries' => [$foreign->id]]))->assertSessionHasErrors('galleries.0');
        $this->actingAs($owner)->post(route('venues.store'), $this->form(['website' => 'javascript:alert(1)']))->assertSessionHasErrors('website');
        $this->assertDatabaseCount('venues', 0);
    }

    public function test_only_the_owner_or_an_admin_edits_and_owner_edits_go_back_to_review(): void
    {
        $owner = User::factory()->create();
        GeoGallery::factory()->for($owner)->create();
        $venue = Venue::factory()->for($owner)->create(['status' => GeoGallery::STATUS_PUBLISHED]);

        $this->actingAs(User::factory()->create())->get(route('venues.edit', $venue))->assertNotFound();
        $this->actingAs(User::factory()->create())->put(route('venues.update', $venue), $this->form())->assertNotFound();

        $this->actingAs($owner)->put(route('venues.update', $venue), $this->form(['name' => 'Renamed']))->assertRedirect(route('dashboard'));
        $this->assertSame(GeoGallery::STATUS_PENDING, $venue->fresh()->status);
        $this->assertSame('Renamed', $venue->fresh()->name);
    }

    public function test_published_venues_appear_in_the_gallery_viewer_and_paid_mode_needs_a_paid_listing(): void
    {
        $owner = User::factory()->create();
        $gallery = GeoGallery::factory()->for($owner)->published()->withPlace()->create();
        $venue = Venue::factory()->for($owner)->create(['status' => GeoGallery::STATUS_PUBLISHED, 'name' => 'Motel Zlatar', 'type' => 'motel']);
        $venue->galleries()->attach($gallery);

        $this->getJson(route('api.galleries.show', $gallery))->assertJsonPath('venues.0.name', 'Motel Zlatar')->assertJsonPath('venues.0.type', 'motel');

        Setting::put('listing_pricing', Setting::LISTING_PAID);
        $this->getJson(route('api.galleries.show', $gallery))->assertJsonCount(0, 'venues');
        $venue->update(['paid_until' => now()->addMonth()]);
        $this->getJson(route('api.galleries.show', $gallery))->assertJsonCount(1, 'venues');

        $owner->forceFill(['blocked_at' => now()])->save();
        $this->getJson(route('api.galleries.show', $gallery->fresh()))->assertNotFound(); // the whole gallery is hidden
    }

    public function test_deleting_a_venue_removes_its_photo(): void
    {
        $owner = User::factory()->create();
        GeoGallery::factory()->for($owner)->create();
        $this->actingAs($owner)->post(route('venues.store'), $this->form(['image' => UploadedFile::fake()->image('k.jpg', 50, 50)]));
        $venue = Venue::sole();

        $this->actingAs($owner)->delete(route('venues.destroy', $venue))->assertRedirect();
        $this->assertModelMissing($venue);
        Storage::disk('public')->assertMissing($venue->thumb_path);
    }
}
