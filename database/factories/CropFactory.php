<?php

namespace Database\Factories;

use App\Models\Crop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Crop>
 */
class CropFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
            'scientific_name' => ucfirst(fake()->word()).' '.fake()->word(),
            'description' => fake()->sentence(),
            'default_dry_threshold' => 40,
            'default_wet_threshold' => 60,
        ];
    }
}
