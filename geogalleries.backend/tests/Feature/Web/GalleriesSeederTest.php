<?php

namespace Tests\Feature\Web;

use App\Models\Admin;
use App\Models\GeoGallery;
use App\Models\User;
use Database\Seeders\GalleriesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** The site's own galleries, safe to run in production: no demo accounts, nothing twice. */
class GalleriesSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/galleries-seed-'.uniqid();
        File::ensureDirectoryExists("{$this->dir}/photos");
        $image = imagecreatetruecolor(40, 30);
        imagejpeg($image, "{$this->dir}/photos/rtanj.jpg");
        File::put("{$this->dir}/galleries.json", json_encode([[
            'title' => 'Rtanj', 'description' => 'A mountain.', 'scene' => 'mountain',
            'places' => [[
                'name' => 'Šiljak', 'description' => 'The top.', 'lat' => 43.776, 'lng' => 21.894, 'altitude' => 1565,
                'facts' => [['Height', '1565 m']],
                'photos' => [['file' => 'rtanj.jpg', 'author' => 'Ana', 'license' => 'CC BY-SA 4.0', 'source' => 'https://commons.wikimedia.org/wiki/File:X.jpg']],
            ]],
        ]]));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_imports_the_galleries_for_the_site_account_once(): void
    {
        app()->bind(GalleriesSeeder::class, fn ($app) => tap($app->build(GalleriesSeeder::class), fn ($s) => $s->directory = $this->dir));

        $this->seed(GalleriesSeeder::class);
        $this->seed(GalleriesSeeder::class); // a second run (every deploy, a re-sync) adds nothing

        $gallery = GeoGallery::sole();
        $this->assertTrue($gallery->user->is(User::siteAccount()));
        $this->assertSame(GeoGallery::STATUS_PUBLISHED, $gallery->status);
        $image = $gallery->places->sole()->images->sole();
        $this->assertSame('Ana', $image->credit['author']);
        $this->assertNotNull($image->original_path);
        $this->assertSame(1, User::count()); // only the site account: no demo users
        $this->assertSame(0, Admin::count());
    }
}
