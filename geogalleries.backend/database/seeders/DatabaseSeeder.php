<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Competition;
use App\Models\GeoGallery;
use App\Models\User;
use BlazingSun\Gdpr\Facades\Gdpr;
use Illuminate\Database\Seeder;

/**
 * Local development and E2E data: site users demo / Password1! and voter / Password1!, the "Geo Galleries" site
 * account (owns the galleries; nobody signs in to it), the admin portal account admin / Password1!
 * (/adminportal/login) and an open competition. Galleries, places and photos come from database/seeders/data/galleries.json;
 * the photos are freely licensed Wikimedia Commons pictures, credited per photo.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo accounts with a known password: never in production.
        abort_if(app()->isProduction(), 500, 'DatabaseSeeder creates demo accounts and must not run in production.');
        $this->call([LegalSeeder::class, FaqSeeder::class]);
        if (User::where('username', 'demo')->exists()) {
            return;
        }

        User::factory()->create(['username' => 'demo', 'email' => 'demo@example.com']);
        User::factory()->create(['username' => 'voter', 'email' => 'voter@example.com']);
        // The demo accounts start with the current terms and privacy policy accepted (no re-consent dialog).
        User::all()->each(fn (User $user) => Gdpr::recordAcceptance($user, request()));
        // The site's own galleries belong to the site account, so they read "by Geo Galleries".
        User::factory()->site()->create(['username' => 'geogalleries', 'email' => 'site@example.com']);
        Admin::factory()->create(['username' => 'admin', 'email' => 'admin@example.com']);

        $competition = Competition::create([
            'title' => 'Najlepša reka 2026', 'description' => 'Most beautiful river gallery.',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ]);

        $this->call(GalleriesSeeder::class); // the site's own galleries (also run in production)
        GeoGallery::where('title', 'like', 'Reka%')->orderBy('id')->get()
            ->each(fn (GeoGallery $gallery) => $competition->entries()->create(['geo_gallery_id' => $gallery->id]));
        $this->call(DemoStoreSeeder::class); // photos and bundles for sale, from the galleries above
    }
}
