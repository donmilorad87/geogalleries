<?php

namespace Database\Factories;

use App\Models\GeoGallery;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Venue> */
class VenueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(Venue::TYPES),
            'name' => fake()->company(),
            'description' => fake()->sentence(),
            'latitude' => fake()->latitude(42, 46),
            'longitude' => fake()->longitude(19, 23),
            'status' => GeoGallery::STATUS_PENDING,
        ];
    }
}
