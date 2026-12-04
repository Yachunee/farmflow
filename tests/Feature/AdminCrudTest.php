<?php

use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\User;

beforeEach(function () {
    $this->farm = Farm::factory()->create();
    $this->admin = User::factory()->systemAdmin()->create(['farm_id' => null]);
});

test('admin pages render', function () {
    $device = Device::factory()->create(['farm_id' => $this->farm->id]);

    foreach ([route('admin.dashboard'), route('admin.users.index'), route('admin.devices.index'), route('admin.devices.show', $device)] as $url) {
        $this->actingAs($this->admin)->get($url)->assertOk();
    }
});

test('device pages are addressed by uuid, not by the guessable integer id', function () {
    $device = Device::factory()->create(['farm_id' => $this->farm->id]);

    expect(route('admin.devices.show', $device))->toEndWith("/admin/devices/{$device->uuid}");

    $this->actingAs($this->admin)->get(route('admin.devices.show', $device))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('device.id', $device->uuid));
    $this->actingAs($this->admin)->get("/admin/devices/{$device->id}")->assertNotFound();
});

test('system admin creates a farm admin account', function () {
    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Juan Dela Cruz',
        'email' => 'juan@example.com',
        'status' => 'active',
        'farm_id' => $this->farm->id,
        'password' => 'S3cure-pass!',
    ])->assertSessionHasNoErrors();

    $user = User::where('email', 'juan@example.com')->firstOrFail();
    expect($user->hasRole(User::ROLE_FARM_ADMIN))->toBeTrue()
        ->and($user->farm_id)->toBe($this->farm->id);
});

test('system admin deactivates a farm admin and keeps the password when blank', function () {
    $user = User::factory()->farmAdmin()->create();
    $hash = $user->password;

    $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
        'name' => $user->name,
        'email' => $user->email,
        'status' => 'inactive',
        'farm_id' => $this->farm->id,
        'password' => '',
    ])->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->status->value)->toBe('inactive')
        ->and($user->password)->toBe($hash);
});

test('system admin cannot edit another system admin', function () {
    $other = User::factory()->systemAdmin()->create();

    $this->actingAs($this->admin)->put(route('admin.users.update', $other), [
        'name' => 'x', 'email' => $other->email, 'status' => 'inactive', 'farm_id' => $this->farm->id,
    ])->assertForbidden();
});

test('registering a device stores only the token hash and flashes the token once', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.devices.store'), [
        'device_code' => 'ESP32-099',
        'name' => 'Test controller',
        'status' => 'active',
        'farm_id' => $this->farm->id,
    ])->assertSessionHasNoErrors();

    $device = Device::where('device_code', 'ESP32-099')->firstOrFail();
    $token = session('deviceToken');

    $response->assertRedirect(route('admin.devices.show', $device));
    expect($token)->toBeString()->not->toBeEmpty()
        ->and($device->api_token_hash)->toBe(hash('sha256', $token))
        ->and($device->api_token_hash)->not->toBe($token)
        ->and($device->toArray())->not->toHaveKey('api_token_hash');
});

test('regenerating a token replaces the hash', function () {
    $device = Device::factory()->create(['farm_id' => $this->farm->id]);
    $old = $device->api_token_hash;

    $this->actingAs($this->admin)->post(route('admin.devices.token', $device))->assertRedirect();

    expect($device->fresh()->api_token_hash)->not->toBe($old)
        ->and($device->fresh()->api_token_hash)->toBe(hash('sha256', session('deviceToken')));
});

test('system admin manages sensor channels', function () {
    $device = Device::factory()->create(['farm_id' => $this->farm->id]);
    $location = FarmLocation::factory()->create(['farm_id' => $this->farm->id]);

    $this->actingAs($this->admin)->post(route('admin.devices.sensors.store', $device), [
        'channel_number' => 5,
        'sensor_type' => 'soil_moisture',
        'location_id' => $location->id,
        'calibration_dry' => 3200,
        'calibration_wet' => 1400,
        'is_active' => true,
    ])->assertSessionHasNoErrors();

    $sensor = DeviceSensor::where('device_id', $device->id)->where('channel_number', 5)->firstOrFail();

    $this->actingAs($this->admin)->post(route('admin.devices.sensors.store', $device), [
        'channel_number' => 5,
        'sensor_type' => 'soil_moisture',
    ])->assertSessionHasErrors('channel_number');

    $this->actingAs($this->admin)->put(route('admin.devices.sensors.update', [$device, $sensor]), [
        'channel_number' => 6,
        'sensor_type' => 'temperature',
        'is_active' => false,
    ])->assertSessionHasNoErrors();

    expect($sensor->fresh()->channel_number)->toBe(6);

    $this->actingAs($this->admin)->delete(route('admin.devices.sensors.destroy', [$device, $sensor]));
    expect($sensor->fresh())->toBeNull();
});

test('sensor channel cannot be wired to a zone of another farm', function () {
    $device = Device::factory()->create(['farm_id' => $this->farm->id]);
    $foreign = FarmLocation::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.devices.sensors.store', $device), [
        'channel_number' => 7,
        'sensor_type' => 'soil_moisture',
        'location_id' => $foreign->id,
    ])->assertSessionHasErrors('location_id');
});

test('sensor routes are scoped to their device', function () {
    $device = Device::factory()->create(['farm_id' => $this->farm->id]);
    $otherSensor = DeviceSensor::factory()->create();

    $this->actingAs($this->admin)->delete(route('admin.devices.sensors.destroy', [$device, $otherSensor]))->assertNotFound();
});
