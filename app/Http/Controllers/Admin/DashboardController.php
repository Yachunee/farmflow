<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\FarmLocation;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform dashboard for the System Administrator (farmflow.md §4.2).
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $devices = Device::withCount('sensors')->orderBy('device_code')->get();

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'farmAdmins' => User::role(User::ROLE_FARM_ADMIN)->count(),
                'activeFarmAdmins' => User::role(User::ROLE_FARM_ADMIN)->where('status', 'active')->count(),
                'devices' => $devices->count(),
                'devicesOnline' => $devices->filter->isOnline()->count(),
                'sensorChannels' => DeviceSensor::count(),
                'zones' => FarmLocation::count(),
            ],
            'devices' => $devices->map(fn (Device $device) => [
                'id' => $device->uuid,
                'code' => $device->device_code,
                'name' => $device->name,
                'status' => $device->status->value,
                'online' => $device->isOnline(),
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
                'sensors' => $device->sensors_count,
            ]),
            'recentLogins' => User::whereNotNull('last_login_at')
                ->latest('last_login_at')
                ->limit(6)
                ->with('roles:id,name')
                ->get(['id', 'name', 'email', 'last_login_at'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->roles->first()?->name,
                    'last_login_at' => $user->last_login_at?->toIso8601String(),
                ]),
        ]);
    }
}
