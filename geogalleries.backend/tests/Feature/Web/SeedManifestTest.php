<?php

namespace Tests\Feature\Web;

use App\Models\GeoGallery;
use Tests\TestCase;

/** The demo/E2E seed data (database/seeders/data/galleries.json) must be complete and credited. */
class SeedManifestTest extends TestCase
{
    public function test_every_gallery_has_a_description_and_credited_photos_for_every_place(): void
    {
        $dir = database_path('seeders/data');
        $galleries = json_decode(file_get_contents("{$dir}/galleries.json"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertGreaterThanOrEqual(4, count($galleries));
        foreach ($galleries as $gallery) {
            $this->assertGreaterThan(200, mb_strlen($gallery['description']), "{$gallery['title']}: description too short");
            $this->assertContains($gallery['scene'], GeoGallery::SCENES);
            $this->assertNotEmpty($gallery['places']);
            foreach ($gallery['places'] as $place) {
                $this->assertTrue(abs($place['lat']) <= 90 && abs($place['lng']) <= 180, "{$place['name']}: bad coordinates");
                $this->assertNotEmpty($place['photos'], "{$place['name']}: no photos");
                foreach ($place['photos'] as $photo) {
                    $this->assertFileExists("{$dir}/photos/{$photo['file']}");
                    $this->assertNotSame('', $photo['author']);
                    $this->assertMatchesRegularExpression('/^(CC BY|CC0|Public domain)/i', $photo['license']);
                    $this->assertStringStartsWith('https://commons.wikimedia.org/', $photo['source']);
                }
            }
        }
    }
}
