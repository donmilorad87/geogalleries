<?php

namespace Database\Seeders;

use App\Http\Controllers\MapController;
use App\Models\GeoGallery;
use App\Models\User;
use App\Services\ImageStore;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * The site's own galleries ("by Geo Galleries") from data/galleries.json + data/photos: places, facts and Wikimedia
 * Commons photos with their credits. Safe in production — no demo accounts, and a gallery whose title already exists
 * is skipped, so it can be run again to add new entries of the manifest:
 *   php artisan db:seed --class=GalleriesSeeder --force
 */
class GalleriesSeeder extends Seeder
{
    /** Manifest folder; tests point it at a small fixture. */
    public ?string $directory = null;

    public function run(ImageStore $images): void
    {
        $dir = $this->directory ?? database_path('seeders/data');
        $manifest = json_decode(file_get_contents("{$dir}/galleries.json"), true, flags: JSON_THROW_ON_ERROR);
        $site = User::siteAccount();
        $existing = GeoGallery::pluck('title')->flip();
        foreach ($manifest as $data) {
            if (! isset($existing[$data['title']])) {
                $this->import($site, $data, $dir, $images);
            }
        }
        MapController::forgetCache();
    }

    private function import(User $site, array $data, string $dir, ImageStore $images): void
    {
        $gallery = $site->galleries()->create([
            'title' => $data['title'], 'description' => $data['description'], 'scene' => $data['scene'], 'status' => GeoGallery::STATUS_PUBLISHED,
        ]);
        foreach ($data['places'] as $position => $place) {
            $model = $gallery->places()->create([
                'name' => $place['name'], 'description' => $place['description'], 'position' => $position,
                'latitude' => $place['lat'], 'longitude' => $place['lng'], 'altitude' => $place['altitude'],
                'facts' => array_map(fn (array $fact) => ['label' => $fact[0], 'value' => $fact[1]], $place['facts']),
            ]);
            foreach ($place['photos'] as $photoPosition => $photo) {
                $file = new UploadedFile("{$dir}/photos/{$photo['file']}", $photo['file'], 'image/jpeg', null, true);
                $model->images()->create($images->store($file, $gallery->storageDirectory()) + [
                    'position' => $photoPosition,
                    'credit' => ['author' => $photo['author'], 'license' => $photo['license'], 'source' => $photo['source']],
                ]);
            }
        }
        $this->command?->info("  {$data['title']}");
    }
}
