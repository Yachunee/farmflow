<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\DeviceCommand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceCommand>
 */
class DeviceCommandFactory extends Factory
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
            'command_type' => 'valve_open',
            'payload' => ['duration_seconds' => 300],
            'status' => 'pending',
            'expires_at' => now()->addMinutes(5),
        ];
    }
}
