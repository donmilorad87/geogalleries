<?php

namespace Database\Factories;

use App\Models\PlaceImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PlaceImage> */
class PlaceImageFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::random(20);

        return [
            'path' => "galleries/factory/{$name}.webp",
            'thumb_path' => "galleries/factory/{$name}-thumb.webp",
            'width' => 1920,
            'height' => 1280,
        ];
    }
}
