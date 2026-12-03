<?php

namespace Database\Factories;

use App\Models\Crop;
use App\Models\FarmLocation;
use App\Models\LocationCrop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocationCrop>
 */
class LocationCropFactory extends Factory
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
            'crop_id' => Crop::factory(),
            'planting_date' => fake()->dateTimeBetween('-60 days', '-7 days'),
            'growth_stage' => fake()->randomElement(['Seedling', 'Vegetative', 'Flowering', 'Fruiting']),
            'is_active' => true,
        ];
    }
}
