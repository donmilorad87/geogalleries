<?php

namespace Database\Seeders;

use App\Models\GeoGallery;
use App\Models\PlaceImage;
use App\Models\Product;
use App\Services\StorePhotoImporter;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local demo store: single photos and themed bundles from the site's own galleries (the first photo of each). The
 * photos are Wikimedia Commons pictures whose licences allow commercial use; each keeps its photographer and licence
 * (StorePhotoImporter). Called by DatabaseSeeder, so never in production.
 */
class DemoStoreSeeder extends Seeder
{
    /** title => [price in cents, gallery titles]; one gallery = a single photo, several = a bundle. */
    private const PRODUCTS = [
        'Plitvička jezera' => [700, ['Plitvička jezera']],
        'Kanjon Uvca' => [700, ['Kanjon Uvca']],
        'Blejsko jezero' => [600, ['Blejsko jezero']],
        'Durmitor' => [800, ['Nacionalni park Durmitor']],
        'Bokokotorski zaliv' => [900, ['Bokokotorski zaliv']],
        'Kanjon Tare' => [500, ['Kanjon Tare']],
        'Jezera Balkana' => [2400, ['Plitvička jezera', 'Blejsko jezero', 'Ohridsko jezero', 'Crno jezero', 'Bohinjsko jezero']],
        'Kanjoni i klisure' => [1900, ['Kanjon Uvca', 'Kanjon Tare', 'Kanjon Matka', 'Klisura Vintgar']],
        'Planine' => [2400, ['Nacionalni park Durmitor', 'Prokletije', 'Dolina Triglavskih jezera', 'Stara planina', 'Lovćen']],
        'Jadranska obala' => [1900, ['Bokokotorski zaliv', 'Zlatni rat', 'Nacionalni park Kornati', 'Nacionalni park Mljet']],
    ];

    public function run(StorePhotoImporter $importer): void
    {
        if (Product::exists()) {
            return;
        }
        $photos = []; // gallery title => StorePhoto, each imported once
        foreach (self::PRODUCTS as $title => [$price, $galleries]) {
            $ids = [];
            foreach ($galleries as $position => $gallery) {
                $photos[$gallery] ??= $importer->import($this->firstImage($gallery));
                $ids[$photos[$gallery]->id] = ['position' => $position];
            }
            $bundle = count($ids) > 1;
            Product::create([
                'title' => $title,
                'description' => $bundle
                    ? 'Paket od '.count($ids).' fotografija u punoj veličini: '.implode(', ', $galleries).'.'
                    : "Fotografija u punoj veličini: {$title}.",
                'price_cents' => $price,
                'author_share_percent' => 0, // the site's own photos: no author to pay
                'active' => true,
            ])->photos()->attach($ids);
        }
    }

    private function firstImage(string $galleryTitle): PlaceImage
    {
        $image = GeoGallery::where('title', $galleryTitle)->first()?->places()->orderBy('position')->first()
            ?->images()->orderBy('position')->first();
        if (! $image instanceof PlaceImage) {
            throw new RuntimeException("Demo store: no photo for the gallery [{$galleryTitle}].");
        }

        return $image;
    }
}
