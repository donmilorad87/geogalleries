<?php

namespace Database\Factories;

use App\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Place> */
class PlaceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->city(),
            'description' => fake()->sentence(),
            'latitude' => fake()->latitude(42, 46),
            'longitude' => fake()->longitude(19, 23),
            'altitude' => null,
            'facts' => [],
        ];
    }
}
