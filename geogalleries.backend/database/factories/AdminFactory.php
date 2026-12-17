<?php

namespace Database\Factories;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Admin> */
class AdminFactory extends Factory
{
    public function definition(): array
    {
        return [
            'username' => 'admin_'.Str::lower(Str::random(8)),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'Password1!',
        ];
    }
}
