<?php

namespace Tests\Support;

use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\StorePhoto;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait CreatesStoreProducts
{
    protected function storePhoto(?User $author = null): StorePhoto
    {
        $name = 'store/'.Str::random(12);
        Storage::disk('local')->put("{$name}-original.jpg", 'original-bytes');
        Storage::disk('public')->put("{$name}.webp", 'preview');
        Storage::disk('public')->put("{$name}-thumb.webp", 'thumb');

        return StorePhoto::create([
            'author_id' => $author?->id, 'author_name' => $author?->username ?? 'Geo Galleries', 'title' => 'Uvac meander',
            'original_path' => "{$name}-original.jpg", 'preview_path' => "{$name}.webp", 'thumb_path' => "{$name}-thumb.webp",
            'width' => 4000, 'height' => 3000,
        ]);
    }

    /** @param  list<StorePhoto>  $photos */
    protected function product(array $photos, int $priceCents = 1000, int $sharePercent = 30, bool $active = true): Product
    {
        $product = Product::create(['title' => 'Uvac at dawn', 'price_cents' => $priceCents, 'author_share_percent' => $sharePercent, 'active' => $active]);
        foreach ($photos as $position => $photo) {
            $product->photos()->attach($photo->id, ['position' => $position]);
        }

        return $product;
    }

    protected function enableGateway(string $code, array $credentials): PaymentGateway
    {
        return PaymentGateway::create(['code' => $code, 'enabled' => true, 'test_mode' => true, 'credentials' => $credentials]);
    }
}
