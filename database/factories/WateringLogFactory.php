<?php

namespace Database\Factories;

use App\Enums\IrrigationMode;
use App\Models\FarmLocation;
use App\Models\WateringLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WateringLog>
 */
class WateringLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-2 days');

        return [
            'location_id' => FarmLocation::factory(),
            'start_time' => $start,
            'end_time' => (clone $start)->modify('+5 minutes'),
            'mode' => IrrigationMode::Auto,
            'status' => 'completed',
        ];
    }

    public function running(): static
    {
        return $this->state(fn (array $attributes) => ['start_time' => now()->subMinute(), 'end_time' => null, 'status' => 'running']);
    }
}
