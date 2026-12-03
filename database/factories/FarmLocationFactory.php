<?php

namespace Database\Factories;

use App\Enums\IrrigationMode;
use App\Models\Farm;
use App\Models\FarmLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FarmLocation>
 */
class FarmLocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'farm_id' => Farm::factory(),
            'name' => ucfirst(fake()->word()).' Zone',
            'code' => 'Z'.fake()->unique()->numerify('###'),
            'description' => fake()->sentence(),
            'irrigation_mode' => IrrigationMode::Auto,
        ];
    }
}
