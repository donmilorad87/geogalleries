<?php

namespace Tests\Feature\Web;

use App\Models\GeoGallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lists_only_published_galleries(): void
    {
        $published = GeoGallery::factory()->published()->withPlace()->create(['title' => 'Stara planina']);
        GeoGallery::factory()->create(['title' => 'Secret draft']);

        $this->get('/')->assertOk()->assertViewIs('home')
            ->assertSee('Stara planina')->assertDontSee('Secret draft')
            ->assertSee(route('galleries.show', $published), false)
            ->assertDontSee('geo-dialog', false); // galleries open on their own page, not in a popup
    }

    public function test_home_shows_12_galleries_per_page_newest_first(): void
    {
        foreach (range(1, 14) as $n) {
            GeoGallery::factory()->published()->create(['title' => "Gallery {$n}"]);
        }

        $this->get('/')->assertOk()
            ->assertViewHas('galleries', fn ($page) => $page->count() === 12 && $page->first()->title === 'Gallery 14' && $page->hasMorePages())
            ->assertSee('Page 1 of 2')
            ->assertSee('?page=2', false)
            ->assertSee('aria-current="page"', false) // numbered links, current page marked
            ->assertSee('name="page"', false);        // "go to page" field
        $this->get('/?page=2')->assertViewHas('galleries', fn ($page) => $page->pluck('title')->all() === ['Gallery 2', 'Gallery 1']);
    }

    public function test_health_reports_ok_when_the_database_answers(): void
    {
        $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_lists_the_users_own_galleries_in_every_status(): void
    {
        $user = User::factory()->create();
        GeoGallery::factory()->for($user)->create(['title' => 'My draft']);
        GeoGallery::factory()->for($user)->published()->create(['title' => 'My live one']);
        GeoGallery::factory()->published()->create(['title' => 'Someone else']);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertViewIs('dashboard')
            ->assertSee('My draft')->assertSee('My live one')->assertDontSee('Someone else');
    }

    public function test_map_page_renders(): void
    {
        $this->get('/map')->assertOk()->assertViewIs('map');
    }
}
