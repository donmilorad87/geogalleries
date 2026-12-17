<?php

namespace Tests\Feature\Web;

use App\Models\Competition;
use App\Models\GeoGallery;
use App\Models\Language;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every public page has an address per language; the address sets the language; hreflang links the versions. */
class LocalizedRoutesTest extends TestCase
{
    use RefreshDatabase;

    private GeoGallery $gallery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gallery = GeoGallery::factory()->published()->withPlace()->create(['title' => 'Uvac']);
    }

    public function test_english_addresses_are_the_default(): void
    {
        $this->assertSame(url('/geo-galleries/'.$this->gallery->slug), route('galleries.show', $this->gallery));
        $this->assertSame(url('/geo-galleries'), route('galleries.index'));
        $this->assertSame(url('/map'), route('map'));
    }

    public function test_the_address_sets_the_language_and_the_site_name(): void
    {
        $this->get('/geo-galerije/'.$this->gallery->slug)->assertOk()
            ->assertSee('<html lang="sr"', false)->assertSee('Geo Galerije');
        $this->assertSame('sr', session('locale'), 'the choice sticks for pages without a translated address');

        $this->get('/geo-galleries/'.$this->gallery->slug)->assertOk()->assertSee('<html lang="en"', false)->assertSee('Geo Galleries');
    }

    public function test_every_public_page_answers_in_every_language(): void
    {
        $competition = Competition::create(['title' => 'Reke', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);
        $pages = [
            'en' => ['/geo-galleries', '/map', '/competitions', "/competitions/{$competition->id}", '/faq'],
            'sr' => ['/geo-galerije', '/karta', '/takmicenja', "/takmicenja/{$competition->id}", '/cesta-pitanja'],
            'fr' => ['/geo-galeries', '/carte', '/concours', "/concours/{$competition->id}", '/questions-frequentes'],
            'es' => ['/geo-galerias', '/mapa', '/concursos', "/concursos/{$competition->id}", '/preguntas-frecuentes'],
        ];
        foreach ($pages as $locale => $paths) {
            foreach ($paths as $path) {
                $this->get($path)->assertOk()->assertSee("<html lang=\"{$locale}\"", false);
            }
        }
    }

    public function test_links_on_a_page_use_that_pages_language(): void
    {
        $this->get('/geo-galerije')->assertOk()
            ->assertSee(url('/geo-galerije/'.$this->gallery->slug), false)
            ->assertSee(url('/karta'), false)
            ->assertDontSee(url('/geo-galleries/'.$this->gallery->slug), false);
    }

    public function test_hreflang_links_every_language_version_with_x_default_and_canonical(): void
    {
        $response = $this->get('/geo-galerije/'.$this->gallery->slug);
        $slug = $this->gallery->slug;

        $response->assertSee('<link rel="canonical" href="'.url("/geo-galerije/{$slug}").'">', false);
        foreach (['en' => 'geo-galleries', 'sr' => 'geo-galerije', 'fr' => 'geo-galeries', 'es' => 'geo-galerias'] as $locale => $segment) {
            $response->assertSee('<link rel="alternate" hreflang="'.$locale.'" href="'.url("/{$segment}/{$slug}").'">', false);
        }
        $response->assertSee('<link rel="alternate" hreflang="x-default" href="'.url("/geo-galleries/{$slug}").'">', false);
    }

    public function test_switching_language_opens_the_same_page_in_that_language(): void
    {
        $from = url('/geo-galleries/'.$this->gallery->slug);
        $this->from($from)->post(route('locale', 'sr'))->assertRedirect(url('/geo-galerije/'.$this->gallery->slug));
        $this->from(url('/takmicenja'))->post(route('locale', 'fr'))->assertRedirect(url('/concours'));
        $this->from(url('/dashboard'))->post(route('locale', 'es'))->assertRedirect(url('/dashboard')); // no translated address
    }

    public function test_old_addresses_redirect_permanently(): void
    {
        $this->get('/galleries/'.$this->gallery->slug)->assertRedirect(url('/geo-galleries/'.$this->gallery->slug))->assertStatus(301);
        $this->withSession(['locale' => 'sr'])->get('/galleries/'.$this->gallery->slug)->assertRedirect(url('/geo-galerije/'.$this->gallery->slug));
    }

    public function test_a_language_without_translated_addresses_uses_the_english_ones_and_keeps_its_language(): void
    {
        Language::create(['code' => 'de', 'name' => 'Deutsch', 'is_active' => true]);

        $this->withSession(['locale' => 'de'])->get('/geo-galleries')->assertOk()->assertSee('<html lang="de"', false)
            ->assertSee(url('/geo-galleries/'.$this->gallery->slug), false);
    }
}
