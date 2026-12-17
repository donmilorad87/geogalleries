<?php

namespace Tests\Feature\Web;

use App\Models\Competition;
use App\Models\GeoGallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A gallery opened from a competition: /competitions/{id}/geo-galleries/{slug}, browsing only that competition. */
class CompetitionGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_viewer_holds_only_the_competitions_galleries_with_competition_addresses(): void
    {
        $competition = Competition::create(['title' => 'Reke', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);
        $first = GeoGallery::factory()->published()->withPlace()->create(['title' => 'Drina']);
        $second = GeoGallery::factory()->published()->withPlace()->create(['title' => 'Lim']);
        GeoGallery::factory()->published()->withPlace()->create(['title' => 'Not entered']);
        $competition->entries()->create(['geo_gallery_id' => $first->id]);
        $competition->entries()->create(['geo_gallery_id' => $second->id]);

        $url = route('competitions.galleries.show', [$competition, $second]);
        $this->assertSame(url("/competitions/{$competition->id}/geo-galleries/{$second->slug}"), $url);

        $viewer = $this->get($url)->assertOk()->assertSee('Reke')->viewData('viewer');
        $this->assertSame(['Drina', 'Lim'], array_column($viewer['galleries'], 'title'), 'entry order, nothing else');
        $this->assertSame(1, $viewer['start']);
        $this->assertNull($viewer['paging'], 'all entries are loaded: no story pages');
        $this->assertSame(route('competitions.galleries.show', [$competition, $first]), $viewer['galleries'][0]['url']);

        $this->get(route('competitions.show', $competition))->assertSee($url, false);
        $this->get("/takmicenja/{$competition->id}/geo-galerije/{$second->slug}")->assertOk()->assertSee('<html lang="sr"', false);
    }

    public function test_a_gallery_outside_the_competition_or_unpublished_is_not_found_there(): void
    {
        $competition = Competition::create(['title' => 'Reke', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);
        $outside = GeoGallery::factory()->published()->withPlace()->create();
        $hidden = GeoGallery::factory()->pending()->withPlace()->create();
        $competition->entries()->create(['geo_gallery_id' => $hidden->id]);

        $this->get(route('competitions.galleries.show', [$competition, $outside]))->assertNotFound();
        $this->get(route('competitions.galleries.show', [$competition, $hidden]))->assertNotFound();
    }
}
