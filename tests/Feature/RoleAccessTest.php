<?php

use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Every page, opened by each role: the role's own pages load, the other role's pages are forbidden.
 */
beforeEach(function () {
    Http::fake(['*' => Http::response('down', 503)]);

    $this->farm = Farm::factory()->create();
    $this->zone = FarmLocation::factory()->create(['farm_id' => $this->farm->id]);
    $this->device = Device::factory()->online()->create(['farm_id' => $this->farm->id]);
    DeviceSensor::factory()->create(['device_id' => $this->device->id, 'location_id' => $this->zone->id, 'channel_number' => 1]);
});

/**
 * @return array<string, string>
 */
function farmPages(FarmLocation $zone): array
{
    return [
        'farm.dashboard' => route('farm.dashboard'),
        'farm.locations.index' => route('farm.locations.index'),
        'farm.locations.create' => route('farm.locations.create'),
        'farm.locations.show' => route('farm.locations.show', $zone),
        'farm.locations.edit' => route('farm.locations.edit', $zone),
        'farm.crops.index' => route('farm.crops.index'),
        'farm.weather.index' => route('farm.weather.index'),
        'farm.reports.index' => route('farm.reports.index'),
        'farm.reports.export' => route('farm.reports.export'),
        'farm.profile.edit' => route('farm.profile.edit'),
        'devices.status' => route('devices.status'),
    ];
}

/**
 * @return array<string, string>
 */
function platformPages(Device $device): array
{
    return [
        'admin.dashboard' => route('admin.dashboard'),
        'admin.farms.index' => route('admin.farms.index'),
        'admin.users.index' => route('admin.users.index'),
        'admin.devices.index' => route('admin.devices.index'),
        'admin.devices.show' => route('admin.devices.show', $device),
    ];
}

/**
 * @return array<string, string>
 */
function sharedPages(): array
{
    return [
        'audit.index' => route('audit.index'),
        'settings.profile' => route('settings.profile'),
        'settings.password' => route('settings.password'),
        'settings.appearance' => route('settings.appearance'),
    ];
}

test('farm admin opens every farm page and no platform page', function () {
    $user = User::factory()->farmAdmin()->create(['farm_id' => $this->farm->id]);

    foreach ([...farmPages($this->zone), ...sharedPages()] as $name => $url) {
        expect($this->actingAs($user)->get($url)->getStatusCode())->toBe(200, $name);
    }

    foreach (platformPages($this->device) as $name => $url) {
        expect($this->actingAs($user)->get($url)->getStatusCode())->toBe(403, $name);
    }
});

test('system admin opens every platform page and no farm page', function (bool $hasFarm) {
    $user = User::factory()->systemAdmin()->create(['farm_id' => $hasFarm ? $this->farm->id : null]);

    foreach ([...platformPages($this->device), ...sharedPages()] as $name => $url) {
        expect($this->actingAs($user)->get($url)->getStatusCode())->toBe(200, $name);
    }

    foreach (farmPages($this->zone) as $name => $url) {
        expect($this->actingAs($user)->get($url)->getStatusCode())->toBe(403, $name);
    }
})->with(['with a farm' => true, 'without a farm' => false]);
