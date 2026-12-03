<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only device health for both roles (farmflow.md §4.2 "View device status").
 */
class DeviceStatusController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $devices = Device::query()
            ->unless($user->isSystemAdmin(), fn ($query) => $query->where('farm_id', $user->farm_id))
            ->with(['sensors.location:id,code,name', 'sensors.latestReading'])
            ->orderBy('device_code')
            ->get();

        return Inertia::render('devices/status', [
            'devices' => $devices->map(fn (Device $device) => [
                ...$device->only(['id', 'device_code', 'name', 'firmware_version']),
                'status' => $device->status->value,
                'online' => $device->isOnline(),
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
                'sensors' => $device->sensors->map(fn (DeviceSensor $sensor) => [
                    'id' => $sensor->id,
                    'channel' => $sensor->channel_number,
                    'type' => $sensor->sensor_type->label(),
                    'location' => $sensor->location?->name,
                    'value' => $sensor->latestReading?->moisture_value,
                    'recorded_at' => $sensor->latestReading?->recorded_at?->toIso8601String(),
                    'active' => $sensor->is_active,
                ]),
            ]),
        ]);
    }
}
