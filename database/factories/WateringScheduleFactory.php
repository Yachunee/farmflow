<?php

namespace Database\Factories;

use App\Models\FarmLocation;
use App\Models\WateringSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WateringSchedule>
 */
class WateringScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => FarmLocation::factory(),
            'start_time' => '06:00:00',
            'duration_seconds' => 300,
            'days_of_week' => [1, 3, 5],
            'enabled' => true,
        ];
    }
}
