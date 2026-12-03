<?php

namespace Database\Seeders;

use App\Enums\IrrigationMode;
use App\Models\Crop;
use App\Models\Device;
use App\Models\Farm;
use App\Models\SensorReading;
use App\Models\WateringLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample partner farm: 4 zones, 1 ESP32 with 4 soil-moisture channels, 48h of readings (farmflow.md §1.1).
 */
class FarmSeeder extends Seeder
{
    public function run(): Farm
    {
        $farm = Farm::create([
            'name' => 'Partner Farm',
            'address' => 'General Santos City, South Cotabato',
            'latitude' => 6.1164,
            'longitude' => 125.1716,
            'timezone' => 'Asia/Manila',
            'description' => 'Pilot farm for the FarmFlow smart irrigation system.',
        ]);

        $crops = collect([
            ['Tomato', 'Solanum lycopersicum', 45, 70],
            ['Lettuce', 'Lactuca sativa', 50, 75],
            ['Chili', 'Capsicum annuum', 35, 60],
            ['Cucumber', 'Cucumis sativus', 45, 70],
        ])->map(fn (array $crop) => Crop::create([
            'name' => $crop[0],
            'scientific_name' => $crop[1],
            'default_dry_threshold' => $crop[2],
            'default_wet_threshold' => $crop[3],
        ]));

        $device = Device::factory()->online()->create([
            'farm_id' => $farm->id,
            'device_code' => 'ESP32-001',
            'name' => 'Main field controller',
        ]);

        /** Base moisture per zone so the dashboard shows dry, good and wet states. */
        $baseMoisture = [38, 62, 30, 55];

        foreach ($crops as $index => $crop) {
            $number = $index + 1;

            $location = $farm->locations()->create([
                'name' => "{$crop->name} Zone",
                'code' => sprintf('Z%02d', $number),
                'description' => "Drip-irrigated {$crop->name} beds, valve {$number}.",
                'irrigation_mode' => IrrigationMode::Auto,
            ]);

            $location->locationCrops()->create([
                'crop_id' => $crop->id,
                'planting_date' => now()->subDays(20 + $number * 5),
                'growth_stage' => 'Vegetative',
                'is_active' => true,
            ]);

            $location->irrigationSetting()->create([
                'dry_threshold' => $crop->default_dry_threshold,
                'wet_threshold' => $crop->default_wet_threshold,
                'max_runtime_seconds' => 600,
            ]);

            $sensor = $device->sensors()->create([
                'location_id' => $location->id,
                'sensor_type' => 'soil_moisture',
                'channel_number' => $number,
                'calibration_dry' => 3200,
                'calibration_wet' => 1400,
            ]);

            $this->seedReadings($sensor->id, $baseMoisture[$index]);

            WateringLog::factory()->count(3)->create([
                'location_id' => $location->id,
                'device_id' => $device->id,
            ]);
        }

        return $farm;
    }

    /**
     * 48 hours of readings every 30 minutes, drying out and recovering on a daily curve.
     */
    private function seedReadings(int $sensorId, float $base): void
    {
        $start = Carbon::now()->subHours(48);

        $rows = collect(range(0, 96))->map(function (int $step) use ($sensorId, $base, $start) {
            $at = $start->copy()->addMinutes($step * 30);
            $hour = $at->hour + $at->minute / 60;

            return [
                'device_sensor_id' => $sensorId,
                'moisture_value' => round($base + 8 * sin(($step / 48) * M_PI) + mt_rand(-150, 150) / 100, 2),
                'temperature' => round(27 + 5 * sin((($hour - 8) / 24) * 2 * M_PI) + mt_rand(-50, 50) / 100, 2),
                'humidity' => round(75 - 12 * sin((($hour - 8) / 24) * 2 * M_PI), 2),
                'recorded_at' => $at,
                'created_at' => $at,
            ];
        });

        SensorReading::insert($rows->all());
    }
}
