<?php

namespace Database\Factories;

use App\Models\Bike;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bike>
 */
class BikeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->words(3, true),
            'category' => fake()->randomElement(array_keys(Bike::CATEGORIES)),
            'description' => fake()->sentence(),
            'photos' => ['uploads/'.fake()->uuid().'.webp'],
        ];
    }
}
