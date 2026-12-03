<?php

namespace App\Http\Controllers\Api;

use App\Enums\SensorType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreReadingsRequest;
use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\FarmLocation;
use App\Models\SensorReading;
use App\Services\IrrigationEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DeviceReadingController extends Controller
{
    /**
     * Store a batch of channel readings from the ESP32, converting raw ADC moisture with the channel calibration.
     */
    public function store(StoreReadingsRequest $request, IrrigationEngine $engine): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $sensors = $device->sensors()->where('is_active', true)->get()->keyBy('channel_number');

        $rows = collect($request->validated('readings'))
            ->map(fn (array $reading) => $this->toRow($sensors[$reading['channel']], $reading))
            ->filter();

        DB::transaction(fn () => $rows->each(fn (array $row) => SensorReading::create($row)));

        // React to fresh soil data straight away (e.g. close a valve at the wet threshold) instead of waiting for the next tick.
        FarmLocation::whereIn('id', $sensors->pluck('location_id')->filter()->unique())
            ->get()
            ->each(fn (FarmLocation $location) => $engine->evaluate($location));

        return response()->json(['stored' => $rows->count()], 201);
    }

    /**
     * @param  array{channel: int, raw?: int|null, value?: float|null, temperature?: float|null, humidity?: float|null, recorded_at?: string|null}  $reading
     * @return array{device_sensor_id: int, moisture_value: float|null, temperature: float|null, humidity: float|null, recorded_at: mixed}|null
     */
    private function toRow(DeviceSensor $sensor, array $reading): ?array
    {
        $value = isset($reading['value']) ? (float) $reading['value'] : null;
        $temperature = isset($reading['temperature']) ? (float) $reading['temperature'] : null;
        $humidity = isset($reading['humidity']) ? (float) $reading['humidity'] : null;
        $moisture = null;

        // shortcut: water_level channels are not stored yet; add a column when a tank sensor is fitted.
        match ($sensor->sensor_type) {
            SensorType::SoilMoisture => $moisture = isset($reading['raw']) ? ($sensor->moisturePercent($reading['raw']) ?? $value) : $value,
            SensorType::Temperature => $temperature = $value ?? $temperature,
            SensorType::Humidity => $humidity = $value ?? $humidity,
            SensorType::WaterLevel => null,
        };

        if ($moisture === null && $temperature === null && $humidity === null) {
            return null;
        }

        return [
            'device_sensor_id' => $sensor->id,
            'moisture_value' => $moisture,
            'temperature' => $temperature,
            'humidity' => $humidity,
            'recorded_at' => $reading['recorded_at'] ?? now(),
        ];
    }
}
