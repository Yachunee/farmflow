<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeviceSensorRequest;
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
        $device->sensors()->create($request->validated());

        return back()->with('success', "Channel {$request->integer('channel_number')} added.");
    }

    public function update(DeviceSensorRequest $request, Device $device, DeviceSensor $sensor): RedirectResponse
    {
        $sensor->update($request->validated());

        return back()->with('success', "Channel {$sensor->channel_number} saved.");
    }

    public function destroy(Device $device, DeviceSensor $sensor): RedirectResponse
    {
        $sensor->delete();

        return back()->with('success', "Channel {$sensor->channel_number} removed.");
    }
}
