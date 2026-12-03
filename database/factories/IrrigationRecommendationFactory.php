<?php

namespace Database\Factories;

use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IrrigationRecommendation>
 */
class IrrigationRecommendationFactory extends Factory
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
            'recommendation' => 'water',
            'reason' => 'Soil moisture is below the dry threshold and no rain is forecast.',
            'status' => 'pending',
        ];
    }
}
