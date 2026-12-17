<?php

namespace Database\Factories;

use App\Models\GeoGallery;
use App\Models\Place;
use App\Models\PlaceImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GeoGallery> */
class GeoGalleryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'status' => GeoGallery::STATUS_DRAFT,
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => GeoGallery::STATUS_PENDING]);
    }

    public function published(): static
    {
        return $this->state(['status' => GeoGallery::STATUS_PUBLISHED]);
    }

    /** $count places, each with $images photo rows (files are not written). */
    public function withPlace(int $count = 1, int $images = 1): static
    {
        return $this->has(
            Place::factory()->count($count)->has(PlaceImage::factory()->count($images), 'images'),
            'places',
        );
    }
}
