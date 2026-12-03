<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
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
            'user_id' => User::factory(),
            'action' => 'zone.updated',
            'subject_type' => (new FarmLocation)->getMorphClass(),
            'subject_id' => 1,
            'description' => 'Updated zone '.fake()->word().'.',
            'changes' => ['irrigation_mode' => ['from' => 'manual', 'to' => 'auto']],
            'ip_address' => fake()->ipv4(),
        ];
    }
}
