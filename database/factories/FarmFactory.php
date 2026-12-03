<?php

namespace Database\Factories;

use App\Models\Farm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Farm>
 */
class FarmFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->lastName().' Farm',
            'address' => fake()->city(),
            'latitude' => fake()->latitude(5, 7),
            'longitude' => fake()->longitude(124, 126),
            'timezone' => 'Asia/Manila',
        ];
    }
}
