<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeviceStatus;
use App\Enums\SensorType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeviceRequest;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\Farm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ESP32 registration and configuration (farmflow.md §3 module 04).
 */
class DeviceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/devices/index', [
            'farms' => Farm::orderBy('name')->get(['id', 'name']),
            'devices' => Device::with('farm:id,name')->withCount('sensors')->orderBy('device_code')->get()
                ->map(fn (Device $device) => [
                    'id' => $device->uuid,
                    ...$device->only(['device_code', 'name', 'firmware_version']),
                    'farm' => $device->farm?->name,
                    'status' => $device->status->value,
                    'online' => $device->isOnline(),
                    'last_seen_at' => $device->last_seen_at?->toIso8601String(),
                    'sensors' => $device->sensors_count,
                ]),
            'statuses' => array_column(DeviceStatus::cases(), 'value'),
        ]);
    }

    public function store(DeviceRequest $request): RedirectResponse
    {
        $device = new Device([
            ...$request->validated(),
        ]);
        $token = $device->issueToken();
        $device->save();
        AuditLog::record('device.registered', $device, "Registered ESP32 {$device->device_code}.", $device->farm_id);

        return to_route('admin.devices.show', $device)
            ->with('success', "{$device->device_code} registered.")
            ->with('deviceToken', $token);
    }

    public function show(Device $device): Response
    {
        $device->load(['sensors.location:id,name,code', 'sensors.latestReading']);

        return Inertia::render('admin/devices/show', [
            'device' => [
                'id' => $device->uuid,
                ...$device->only(['device_code', 'name', 'firmware_version']),
                'status' => $device->status->value,
                'online' => $device->isOnline(),
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
            ],
            'sensors' => $device->sensors->map(fn (DeviceSensor $sensor) => [
                ...$sensor->only(['id', 'channel_number', 'location_id', 'calibration_dry', 'calibration_wet', 'is_active']),
                'sensor_type' => $sensor->sensor_type->value,
                'location' => $sensor->location ? "{$sensor->location->code} · {$sensor->location->name}" : null,
                'last_value' => $sensor->latestReading?->moisture_value,
                'last_reading_at' => $sensor->latestReading?->recorded_at?->toIso8601String(),
            ]),
            'locations' => $device->farm->locations()->orderBy('code')->get(['id', 'code', 'name']),
            'statuses' => array_column(DeviceStatus::cases(), 'value'),
            'sensorTypes' => array_map(fn (SensorType $type) => ['value' => $type->value, 'label' => $type->label()], SensorType::cases()),
        ]);
    }

    public function update(DeviceRequest $request, Device $device): RedirectResponse
    {
        $device->update($request->validated());

        if ($changes = AuditLog::changesOf($device)) {
            AuditLog::record('device.updated', $device, "Changed ESP32 {$device->device_code}.", $device->farm_id, $changes);
        }

        return back()->with('success', 'Device saved.');
    }

    /**
     * Rotate the ESP32 API token; the old token stops working immediately.
     */
    public function regenerateToken(Request $request, Device $device): RedirectResponse
    {
        $token = $device->issueToken();
        $device->save();
        AuditLog::record('device.token_rotated', $device, "Rotated the API token of ESP32 {$device->device_code}; the old token no longer works.", $device->farm_id);

        return back()
            ->with('success', 'New token issued. Update the ESP32 firmware configuration.')
            ->with('deviceToken', $token);
    }
}
