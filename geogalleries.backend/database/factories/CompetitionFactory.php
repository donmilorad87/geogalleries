<?php

namespace Database\Factories;

use App\Models\Competition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Competition> */
class CompetitionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeek(),
        ];
    }

    public function open(): static
    {
        return $this->state(['starts_at' => now()->subDay(), 'ends_at' => now()->addWeek()]);
    }

    public function upcoming(): static
    {
        return $this->state(['starts_at' => now()->addDay(), 'ends_at' => now()->addWeek()]);
    }

    public function closed(): static
    {
        return $this->state(['starts_at' => now()->subMonth(), 'ends_at' => now()->subDay()]);
    }
}
