<?php

namespace Tests\Feature\Api;

use App\Models\GeoGallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pages of published galleries for the viewer's story carousel (12 per page, newest first). */
class GalleryIndexApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_of_published_galleries_newest_first(): void
    {
        foreach (range(1, 14) as $n) {
            GeoGallery::factory()->published()->create(['title' => "G{$n}"]);
        }
        GeoGallery::factory()->create(['title' => 'Draft']);

        $this->getJson(route('api.galleries.index', ['page' => 2]))->assertOk()
            ->assertJsonPath('page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('total', 14)
            ->assertJsonCount(2, 'galleries')
            ->assertJsonPath('galleries.0.title', 'G2')
            ->assertJsonStructure(['galleries' => [['slug', 'title', 'cover', 'image', 'api', 'url']]]);
    }

    public function test_each_gallery_names_its_neighbours_in_story_order(): void
    {
        $older = GeoGallery::factory()->published()->create(['title' => 'Older', 'created_at' => now()->subDays(2)]);
        $middle = GeoGallery::factory()->published()->create(['title' => 'Middle', 'created_at' => now()->subDay()]);
        $tieA = GeoGallery::factory()->published()->create(['title' => 'Newest A', 'created_at' => now()->startOfMinute()]);
        $tieB = GeoGallery::factory()->published()->create(['title' => 'Newest B', 'created_at' => now()->startOfMinute()]);
        GeoGallery::factory()->create(['title' => 'Draft in between', 'created_at' => now()->subHours(30)]);

        // Story order (newest first, id breaks ties): Newest B, Newest A, Middle, Older.
        $this->getJson(route('api.galleries.show', $tieB))->assertJsonPath('prev', null)->assertJsonPath('next.title', 'Newest A');
        $this->getJson(route('api.galleries.show', $tieA))->assertJsonPath('prev.title', 'Newest B')->assertJsonPath('next.title', 'Middle');
        $this->getJson(route('api.galleries.show', $middle))->assertJsonPath('prev.title', 'Newest A')->assertJsonPath('next.title', 'Older');
        $this->getJson(route('api.galleries.show', $older))->assertJsonPath('prev.title', 'Middle')->assertJsonPath('next', null);
    }

    public function test_out_of_range_pages_are_clamped(): void
    {
        GeoGallery::factory()->published()->create();

        $this->getJson(route('api.galleries.index', ['page' => 99]))->assertOk()->assertJsonPath('page', 1)->assertJsonCount(1, 'galleries');
    }
}
