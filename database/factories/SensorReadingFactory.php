<?php

namespace Database\Factories;

use App\Models\DeviceSensor;
use App\Models\SensorReading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SensorReading>
 */
class SensorReadingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_sensor_id' => DeviceSensor::factory(),
            'moisture_value' => fake()->randomFloat(2, 20, 80),
            'temperature' => fake()->randomFloat(2, 24, 34),
            'humidity' => fake()->randomFloat(2, 55, 90),
            'recorded_at' => now(),
        ];
    }
}
