<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles and permissions from farmflow.md §4.2 / §4.3. Safe to re-run.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    public const ROLE_PERMISSIONS = [
        User::ROLE_SYSTEM_ADMIN => [
            'dashboard.view',
            'users.manage',
            'farms.manage',
            'devices.manage',
            'devices.view',
            'farm.view',
            'sensors.view',
            'weather.view',
            'reports.view',
            'system.settings',
            'audit.view',
        ],
        User::ROLE_FARM_ADMIN => [
            'farm.view',
            'farm.manage',
            'devices.view',
            'locations.manage',
            'crops.manage',
            'sensors.view',
            'weather.view',
            'irrigation.manage',
            'irrigation.manual',
            'irrigation.settings',
            'schedules.manage',
            'reports.view',
            'audit.view',
            'alerts.manage',
        ],
    ];

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (array_unique(array_merge(...array_values(self::ROLE_PERMISSIONS))) as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // The registrar cached the permission list before the new rows existed.
        $registrar->forgetCachedPermissions();

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }
    }
}
