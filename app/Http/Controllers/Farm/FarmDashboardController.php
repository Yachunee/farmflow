<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use App\Models\SensorReading;
use App\Models\WateringLog;
use App\Services\FarmSetup;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Farm overview (farmflow.md §3 module 02).
 */
class FarmDashboardController extends Controller
{
    public function __invoke(Request $request, WeatherService $weather, FarmSetup $setup): Response
    {
        $farm = $request->user()->farm()->firstOrFail();
        $current = $weather->current($farm);

        $zones = $farm->locations()->withSummary()->orderBy('code')->get()
            ->map(fn (FarmLocation $location) => $location->summary());

        $device = $farm->devices()->latest('last_seen_at')->first();
        $moistures = $zones->pluck('moisture')->filter(fn ($value) => $value !== null);

        return Inertia::render('farm/dashboard', [
            'stats' => [
                'zones' => $zones->count(),
                'deviceOnline' => $device?->isOnline(),
                'deviceLastSeen' => $device?->last_seen_at?->toIso8601String(),
                'averageMoisture' => $moistures->isEmpty() ? null : round($moistures->avg(), 1),
                'activeWatering' => WateringLog::whereIn('location_id', $zones->pluck('id'))->whereNull('end_time')->count(),
                'dryZones' => $zones->where('status', 'dry')->count(),
            ],
            'zones' => $zones,
            'moistureTrend' => $this->hourlyMoisture($farm->id),
            'device' => $device ? $this->deviceSummary($device) : null,
            'setup' => $setup->checklist($farm),
            'weather' => [
                'hasCoordinates' => $farm->latitude !== null && $farm->longitude !== null,
                'current' => $current ? [
                    'temperature' => $current->temperature,
                    'humidity' => $current->humidity,
                    'code' => $current->weather_code,
                ] : null,
                'outlook' => $weather->outlook($farm),
                'warnings' => $weather->warnings($farm),
            ],
            'recommendations' => IrrigationRecommendation::with('location:id,name')
                ->whereIn('location_id', $zones->pluck('id'))
                ->pending()
                ->latest()
                ->get()
                ->map(fn (IrrigationRecommendation $recommendation) => $recommendation->present()),
            'failedCommands' => DeviceCommand::with('location:id,name')
                ->whereIn('location_id', $zones->pluck('id'))
                ->where('status', DeviceCommand::STATUS_FAILED)
                ->where('updated_at', '>=', now()->subDay())
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (DeviceCommand $command) => [
                    'id' => $command->id,
                    'zone' => $command->location?->name,
                    'type' => $command->command_type,
                    'error' => $command->payload['error'] ?? 'Device reported a failure.',
                    'at' => $command->updated_at->toIso8601String(),
                ]),
        ]);
    }

    /**
     * Hourly average moisture per zone code over the last 24 hours: [{time, Z01: 41.2, Z02: ...}].
     *
     * @return list<array<string, float|string>>
     */
    private function hourlyMoisture(int $farmId): array
    {
        return SensorReading::query()
            ->join('device_sensors', 'device_sensors.id', '=', 'sensor_readings.device_sensor_id')
            ->join('farm_locations', 'farm_locations.id', '=', 'device_sensors.location_id')
            ->where('farm_locations.farm_id', $farmId)
            ->where('sensor_readings.recorded_at', '>=', now()->subDay())
            ->whereNotNull('sensor_readings.moisture_value')
            ->orderBy('sensor_readings.recorded_at')
            ->get(['farm_locations.code', 'sensor_readings.moisture_value', 'sensor_readings.recorded_at'])
            ->groupBy(fn (SensorReading $reading) => $reading->recorded_at->copy()->startOfHour()->toIso8601String())
            ->map(fn ($rows, string $hour) => ['time' => $hour] + $rows->groupBy('code')
                ->map(fn ($group) => round($group->avg('moisture_value'), 1))
                ->all())
            ->values()
            ->all();
    }

    /**
     * @return array{code: string, name: string, online: bool, last_seen_at: string|null, firmware_version: string|null}
     */
    private function deviceSummary(Device $device): array
    {
        return [
            'code' => $device->device_code,
            'name' => $device->name,
            'online' => $device->isOnline(),
            'last_seen_at' => $device->last_seen_at?->toIso8601String(),
            'firmware_version' => $device->firmware_version,
        ];
    }
}
