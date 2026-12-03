<?php

namespace Database\Factories;

use App\Models\Farm;
use App\Models\WeatherRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeatherRecord>
 */
class WeatherRecordFactory extends Factory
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
            'temperature' => fake()->randomFloat(2, 24, 34),
            'humidity' => fake()->randomFloat(2, 55, 90),
            'rainfall' => fake()->randomFloat(2, 0, 10),
            'rain_probability' => fake()->randomFloat(2, 0, 100),
            'is_forecast' => false,
            'recorded_at' => now(),
        ];
    }
}
