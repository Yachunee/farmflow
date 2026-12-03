<?php

namespace Database\Factories;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\Farm;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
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
            'device_code' => 'ESP32-'.fake()->unique()->numerify('###'),
            'name' => 'Main controller',
            'api_token_hash' => hash('sha256', Str::random(40)),
            'status' => DeviceStatus::Active,
            'firmware_version' => '1.0.0',
            'last_seen_at' => null,
        ];
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes) => ['last_seen_at' => now()]);
    }
}
