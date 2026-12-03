<?php

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\DeviceSensor;
use App\Models\FarmLocation;
use App\Models\SensorReading;
use App\Models\WateringLog;

beforeEach(function () {
    $this->device = Device::factory()->create();
    $this->token = $this->device->issueToken();
    $this->device->save();
    $this->location = FarmLocation::factory()->create(['farm_id' => $this->device->farm_id]);
    $this->sensor = DeviceSensor::factory()->create([
        'device_id' => $this->device->id,
        'location_id' => $this->location->id,
        'channel_number' => 1,
        'calibration_dry' => 3200,
        'calibration_wet' => 1400,
    ]);
});

test('requests without a valid token are rejected', function () {
    $this->postJson('/api/v1/device/readings', ['readings' => []])->assertUnauthorized();
    $this->withToken('wrong')->getJson('/api/v1/device/commands')->assertUnauthorized();
});

test('a disabled device is refused', function () {
    $this->device->update(['status' => DeviceStatus::Disabled]);

    $this->withToken($this->token)->getJson('/api/v1/device/commands')->assertForbidden();
});

test('a rotated token stops working', function () {
    $this->device->issueToken();
    $this->device->save();

    $this->withToken($this->token)->getJson('/api/v1/device/commands')->assertUnauthorized();
});

test('readings are calibrated, stored and mark the device as seen', function () {
    $this->withToken($this->token)
        ->withHeader('X-Firmware-Version', '1.2.0')
        ->postJson('/api/v1/device/readings', [
            'readings' => [
                ['channel' => 1, 'raw' => 2300, 'temperature' => 29.5, 'humidity' => 70],
            ],
        ])->assertCreated()->assertJson(['stored' => 1]);

    $reading = SensorReading::sole();
    $device = $this->device->fresh();

    expect($reading->moisture_value)->toBe(50.0)
        ->and($reading->temperature)->toBe(29.5)
        ->and($reading->device_sensor_id)->toBe($this->sensor->id)
        ->and($device->isOnline())->toBeTrue()
        ->and($device->firmware_version)->toBe('1.2.0');
});

test('raw values outside calibration are clamped to 0-100 percent', function () {
    $this->withToken($this->token)->postJson('/api/v1/device/readings', [
        'readings' => [['channel' => 1, 'raw' => 4000], ['channel' => 1, 'raw' => 1000]],
    ])->assertCreated();

    expect(SensorReading::orderBy('id')->pluck('moisture_value')->all())->toBe([0.0, 100.0]);
});

test('readings for unknown channels are rejected', function () {
    $this->withToken($this->token)->postJson('/api/v1/device/readings', [
        'readings' => [['channel' => 9, 'value' => 40]],
    ])->assertUnprocessable()->assertJsonValidationErrors('readings.0.channel');

    expect(SensorReading::count())->toBe(0);
});

test('polling returns only this device pending commands and marks them sent', function () {
    $mine = DeviceCommand::factory()->create(['device_id' => $this->device->id, 'location_id' => $this->location->id]);
    DeviceCommand::factory()->create(['device_id' => $this->device->id, 'expires_at' => now()->subMinute()]);
    DeviceCommand::factory()->create();

    $this->withToken($this->token)->getJson('/api/v1/device/commands')
        ->assertOk()
        ->assertJsonCount(1, 'commands')
        ->assertJsonPath('commands.0.id', $mine->id)
        ->assertJsonPath('commands.0.channel', 1);

    expect($mine->fresh()->status)->toBe(DeviceCommand::STATUS_SENT);
    $this->withToken($this->token)->getJson('/api/v1/device/commands')->assertJsonCount(0, 'commands');
});

test('acknowledging a valve open starts a watering log and completion closes it', function () {
    $command = DeviceCommand::factory()->create([
        'device_id' => $this->device->id,
        'location_id' => $this->location->id,
        'payload' => ['duration_seconds' => 300, 'mode' => 'auto'],
        'status' => DeviceCommand::STATUS_SENT,
    ]);

    $this->withToken($this->token)->postJson("/api/v1/device/commands/{$command->id}/ack", ['status' => 'acknowledged'])->assertOk();

    $log = WateringLog::sole();
    expect($log->end_time)->toBeNull()->and($log->status)->toBe(WateringLog::STATUS_RUNNING);

    $this->travel(5)->minutes();
    $this->withToken($this->token)->postJson("/api/v1/device/commands/{$command->id}/ack", ['status' => 'completed'])->assertOk();

    $log->refresh();
    expect($log->end_time)->not->toBeNull()
        ->and($log->status)->toBe(WateringLog::STATUS_COMPLETED)
        ->and((float) $log->water_volume_liters)->toBeGreaterThan(0.0)
        ->and($command->fresh()->status)->toBe(DeviceCommand::STATUS_COMPLETED);
});

test('a failed valve command is recorded without a watering log', function () {
    $command = DeviceCommand::factory()->create(['device_id' => $this->device->id, 'location_id' => $this->location->id]);

    $this->withToken($this->token)->postJson("/api/v1/device/commands/{$command->id}/ack", [
        'status' => 'failed', 'message' => 'Valve stuck',
    ])->assertOk();

    expect($command->fresh()->status)->toBe(DeviceCommand::STATUS_FAILED)
        ->and($command->fresh()->payload['error'])->toBe('Valve stuck')
        ->and(WateringLog::count())->toBe(0);
});

test('an expired command cannot be acknowledged into a watering run', function () {
    $command = DeviceCommand::factory()->create([
        'device_id' => $this->device->id, 'location_id' => $this->location->id, 'status' => DeviceCommand::STATUS_EXPIRED,
    ]);

    $this->withToken($this->token)->postJson("/api/v1/device/commands/{$command->id}/ack", ['status' => 'acknowledged'])->assertStatus(409);

    expect(WateringLog::count())->toBe(0);
});

test('readings older than a week are rejected', function () {
    $this->withToken($this->token)->postJson('/api/v1/device/readings', [
        'readings' => [['channel' => 1, 'value' => 40, 'recorded_at' => now()->subDays(8)->toIso8601String()]],
    ])->assertJsonValidationErrors('readings.0.recorded_at');
});

test('a device cannot acknowledge another device command', function () {
    $foreign = DeviceCommand::factory()->create();

    $this->withToken($this->token)->postJson("/api/v1/device/commands/{$foreign->id}/ack", ['status' => 'completed'])->assertNotFound();
});
