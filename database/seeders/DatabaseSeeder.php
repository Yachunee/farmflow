<?php

namespace Database\Seeders;

use App\Models\Farm;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        // Sample data is not idempotent: a second run would duplicate crops and users.
        if (Farm::query()->exists()) {
            $this->command?->warn('Farm data already seeded. Run `php artisan migrate:fresh --seed` to reset it.');

            return;
        }

        // One transaction, so a failed run leaves no half-seeded farm behind.
        DB::transaction(function () {
            $farm = (new FarmSeeder)->run();

            foreach (config('farmflow.seed_users') as $role => $account) {
                if (blank($account['password']) && ! app()->isLocal()) {
                    throw new RuntimeException("Set the seed password for {$role} in .env before seeding outside local.");
                }

                User::factory()->create([
                    // Zones, crops and irrigation belong to the Farm Admin; the System Admin runs the platform.
                    'farm_id' => $role === User::ROLE_FARM_ADMIN ? $farm->id : null,
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => $account['password'] ?: 'password',
                ])->assignRole($role);
            }
        });
    }
}
