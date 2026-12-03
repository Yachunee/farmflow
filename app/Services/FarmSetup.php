<?php

namespace App\Services;

use App\Enums\IrrigationMode;
use App\Models\Farm;
use App\Models\LocationCrop;
use App\Models\SensorReading;
use App\Models\WateringSchedule;

/**
 * Onboarding checklist for a farm: what is set up and what is left, in the order it has to happen.
 */
class FarmSetup
{
    /**
     * @return list<array{key: string, label: string, hint: string, done: bool, owner: string}>
     */
    public function checklist(Farm $farm): array
    {
        $zoneIds = $farm->locations()->pluck('id');

        $steps = [
            ['profile', 'Confirm the farm location', 'Coordinates and timezone drive the forecast and schedules.', $farm->latitude !== null && $farm->longitude !== null, 'farm'],
            ['zones', 'Add irrigation zones', 'One zone per valve.', $zoneIds->isNotEmpty(), 'farm'],
            ['crops', 'Assign crops to zones', 'Crops set default dry and wet thresholds.', LocationCrop::whereIn('location_id', $zoneIds)->where('is_active', true)->exists(), 'farm'],
            ['controller', 'Wire the ESP32 to your zones', 'The System Administrator registers the controller and maps its channels.', $farm->devices()->whereHas('sensors', fn ($query) => $query->whereIn('location_id', $zoneIds))->exists(), 'admin'],
            ['readings', 'Receive the first soil reading', 'Appears once the controller is powered and online.', SensorReading::whereHas('sensor', fn ($query) => $query->whereIn('location_id', $zoneIds))->exists(), 'device'],
            ['forecast', 'Get the first forecast', 'Fetched hourly from Open-Meteo once coordinates are set.', $farm->weatherRecords()->exists(), 'system'],
            ['irrigation', 'Choose how zones are watered', 'Set a zone to automatic or add a schedule.', $farm->locations()->where('irrigation_mode', IrrigationMode::Auto)->exists()
                || WateringSchedule::whereIn('location_id', $zoneIds)->exists(), 'farm'],
        ];

        return array_map(fn (array $step) => [
            'key' => $step[0],
            'label' => $step[1],
            'hint' => $step[2],
            'done' => $step[3],
            'owner' => $step[4],
        ], $steps);
    }

    /**
     * @return array{done: int, total: int}
     */
    public function progress(Farm $farm): array
    {
        $steps = $this->checklist($farm);

        return ['done' => count(array_filter($steps, fn (array $step) => $step['done'])), 'total' => count($steps)];
    }
}
