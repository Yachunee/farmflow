<?php

namespace Database\Factories;

use App\Models\FarmLocation;
use App\Models\IrrigationSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IrrigationSetting>
 */
class IrrigationSettingFactory extends Factory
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
            'dry_threshold' => 40,
            'wet_threshold' => 60,
            'max_runtime_seconds' => 600,
            'weather_aware' => true,
        ];
    }
}
