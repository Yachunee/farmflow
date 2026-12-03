<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeviceSensorRequest;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DeviceSensor;
use Illuminate\Http\RedirectResponse;

/**
 * Sensor channels on an ESP32 and their zone assignment (farmflow.md §5.3 A).
 */
class DeviceSensorController extends Controller
{
    public function store(DeviceSensorRequest $request, Device $device): RedirectResponse
    {
        $sensor = $device->sensors()->create($request->validated());
        AuditLog::record('sensor.added', $sensor, "Added channel {$sensor->channel_number} to ESP32 {$device->device_code}.", $device->farm_id);

        return back()->with('success', "Channel {$request->integer('channel_number')} added.");
    }

    public function update(DeviceSensorRequest $request, Device $device, DeviceSensor $sensor): RedirectResponse
    {
        $sensor->update($request->validated());

        if ($changes = AuditLog::changesOf($sensor)) {
            AuditLog::record('sensor.updated', $sensor, "Changed channel {$sensor->channel_number} of ESP32 {$device->device_code}.", $device->farm_id, $changes);
        }

        return back()->with('success', "Channel {$sensor->channel_number} saved.");
    }

    public function destroy(Device $device, DeviceSensor $sensor): RedirectResponse
    {
        $sensor->delete();
        AuditLog::record('sensor.removed', $sensor, "Removed channel {$sensor->channel_number} from ESP32 {$device->device_code}.", $device->farm_id);

        return back()->with('success', "Channel {$sensor->channel_number} removed.");
    }
}
