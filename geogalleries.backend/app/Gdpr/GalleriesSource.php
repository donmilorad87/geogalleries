<?php

namespace App\Gdpr;

use App\Models\GeoGallery;
use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;

/** The user's galleries with their places and photo links (GDPR export + erasure; config/gdpr.php). */
class GalleriesSource implements DataSource
{
    public function key(): string
    {
        return 'galleries';
    }

    public function label(): string
    {
        return 'Galleries';
    }

    public function export(Model $user): iterable
    {
        return $user->galleries()->with('places.images')->get()->map(fn (GeoGallery $gallery) => [
            'title' => $gallery->title,
            'description' => $gallery->description,
            'status' => $gallery->status,
            'created_at' => (string) $gallery->created_at,
            'places' => $gallery->places->map(fn ($place) => [
                'name' => $place->name,
                'latitude' => $place->latitude,
                'longitude' => $place->longitude,
                'photos' => $place->images->map(fn ($image) => $image->url())->all(),
            ])->all(),
        ])->all();
    }

    /**
     * Places and images go by FK cascade; each gallery is deleted through the model so its photo folder is removed —
     * after the erase transaction commits (GeoGallery::booted), never before a possible rollback.
     */
    public function erase(Model $user): void
    {
        $user->galleries()->get()->each->delete();
    }
}
