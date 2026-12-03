<?php

namespace Database\Factories;

use App\Enums\SensorType;
use App\Models\Device;
use App\Models\DeviceSensor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceSensor>
 */
class DeviceSensorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'location_id' => null,
            'sensor_type' => SensorType::SoilMoisture,
            'channel_number' => fake()->unique()->numberBetween(1, 16),
            'calibration_dry' => 3200,
            'calibration_wet' => 1400,
            'is_active' => true,
        ];
    }
}
