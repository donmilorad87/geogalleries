<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\GeoGallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_json_has_places_facts_and_photos_for_the_viewer(): void
    {
        $gallery = GeoGallery::factory()->published()->withPlace(images: 2)->create(['title' => 'Temštica']);
        $place = $gallery->places->first();
        $place->update(['facts' => [['label' => 'River width', 'value' => '16 m']], 'altitude' => 762.3]);

        $this->getJson(route('api.galleries.show', $gallery))->assertOk()
            ->assertJsonPath('title', 'Temštica')
            ->assertJsonPath('scene', 'river')
            ->assertJsonPath('author', $gallery->user->username)
            ->assertJsonPath('places.0.name', $place->name)
            ->assertJsonPath('places.0.altitude', 762.3)
            ->assertJsonPath('places.0.facts.0.label', 'River width')
            ->assertJsonCount(2, 'places.0.images')
            ->assertJsonStructure(['places' => [['lat', 'lng', 'images' => [['url', 'thumb', 'width', 'height', 'credit']]]]]);
    }

    public function test_photo_credits_are_included_for_licensed_photos(): void
    {
        $gallery = GeoGallery::factory()->published()->withPlace()->create();
        $credit = ['author' => 'Ivan Medenica', 'license' => 'CC BY-SA 4.0', 'source' => 'https://commons.wikimedia.org/wiki/File:Kanjon_Temstice.jpg'];
        $gallery->places->first()->images->first()->update(['credit' => $credit]);

        $this->getJson(route('api.galleries.show', $gallery))
            ->assertJsonPath('places.0.images.0.credit', $credit);
    }

    public function test_unpublished_gallery_json_is_only_for_owner_and_admin(): void
    {
        $gallery = GeoGallery::factory()->pending()->withPlace()->create();

        $this->getJson(route('api.galleries.show', $gallery))->assertNotFound();
        $this->actingAs($gallery->user)->getJson(route('api.galleries.show', $gallery))->assertOk();
        $this->actingAs(Admin::factory()->create(), 'admin')->getJson(route('api.galleries.show', $gallery))->assertOk();
    }

    public function test_map_json_lists_every_place_of_published_galleries_only(): void
    {
        $published = GeoGallery::factory()->published()->withPlace(count: 2)->create();
        GeoGallery::factory()->pending()->withPlace()->create();

        $this->getJson(route('api.map'))->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.gallery.slug', $published->slug)
            ->assertJsonStructure([['name', 'lat', 'lng', 'thumb', 'gallery' => ['slug', 'title', 'url']]]);
    }
}
