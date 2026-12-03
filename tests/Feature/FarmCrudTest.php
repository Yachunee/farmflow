<?php

use App\Models\Crop;
use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\LocationCrop;
use App\Models\SensorReading;
use App\Models\User;

beforeEach(function () {
    $this->farm = Farm::factory()->create();
    $this->user = User::factory()->farmAdmin()->create(['farm_id' => $this->farm->id]);
});

test('farm admin creates a zone with crop and irrigation settings', function () {
    $crop = Crop::factory()->create();

    $this->actingAs($this->user)->post(route('farm.locations.store'), [
        'name' => 'North bed',
        'code' => 'Z09',
        'irrigation_mode' => 'manual',
        'crop_id' => $crop->id,
        'planting_date' => now()->subWeek()->toDateString(),
        'dry_threshold' => 35,
        'wet_threshold' => 65,
        'max_runtime_seconds' => 300,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $location = FarmLocation::where('code', 'Z09')->firstOrFail();
    expect($location->farm_id)->toBe($this->farm->id)
        ->and((float) $location->irrigationSetting->dry_threshold)->toBe(35.0)
        ->and($location->activeCrop->crop_id)->toBe($crop->id);
});

test('zone thresholds must be ordered', function () {
    $this->actingAs($this->user)->post(route('farm.locations.store'), [
        'name' => 'Bad',
        'code' => 'Z10',
        'irrigation_mode' => 'auto',
        'dry_threshold' => 70,
        'wet_threshold' => 40,
        'max_runtime_seconds' => 300,
    ])->assertSessionHasErrors('wet_threshold');
});

test('farm admin updates and deletes a zone', function () {
    $location = FarmLocation::factory()->create(['farm_id' => $this->farm->id]);

    $this->actingAs($this->user)->put(route('farm.locations.update', $location), [
        'name' => 'Renamed',
        'code' => $location->code,
        'irrigation_mode' => 'off',
        'dry_threshold' => 30,
        'wet_threshold' => 60,
        'max_runtime_seconds' => 600,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($location->fresh()->name)->toBe('Renamed');

    $this->actingAs($this->user)->delete(route('farm.locations.destroy', $location))
        ->assertRedirect(route('farm.locations.index'));

    expect($location->fresh())->toBeNull();
});

test('zone pages render', function () {
    $location = FarmLocation::factory()->create(['farm_id' => $this->farm->id]);

    $this->actingAs($this->user)->get(route('farm.locations.index'))->assertOk();
    $this->actingAs($this->user)->get(route('farm.locations.show', $location))->assertOk();
    $this->actingAs($this->user)->get(route('farm.locations.edit', $location))->assertOk();
    $this->actingAs($this->user)->get(route('farm.dashboard'))->assertOk();
    $this->actingAs($this->user)->get(route('farm.profile.edit'))->assertOk();
});

test('farm admin manages crop profiles', function () {
    $this->actingAs($this->user)->post(route('farm.crops.store'), [
        'name' => 'Eggplant',
        'default_dry_threshold' => 35,
        'default_wet_threshold' => 65,
    ])->assertSessionHasNoErrors();

    $crop = Crop::where('name', 'Eggplant')->firstOrFail();

    $this->actingAs($this->user)->put(route('farm.crops.update', $crop), [
        'name' => 'Eggplant (Talong)',
        'default_dry_threshold' => 30,
        'default_wet_threshold' => 60,
    ])->assertSessionHasNoErrors();

    expect($crop->fresh()->name)->toBe('Eggplant (Talong)');

    $this->actingAs($this->user)->delete(route('farm.crops.destroy', $crop));
    expect($crop->fresh())->toBeNull();
});

test('a crop with plantings cannot be deleted', function () {
    $planting = LocationCrop::factory()->create();

    $this->actingAs($this->user)->delete(route('farm.crops.destroy', $planting->crop_id));

    expect(Crop::find($planting->crop_id))->not->toBeNull();
});

test('zone moisture ignores a newer temperature-only reading', function () {
    $location = FarmLocation::factory()->create(['farm_id' => $this->farm->id]);
    $device = Device::factory()->create(['farm_id' => $this->farm->id]);
    $soil = DeviceSensor::factory()->create(['device_id' => $device->id, 'location_id' => $location->id, 'channel_number' => 1, 'sensor_type' => 'soil_moisture']);
    $air = DeviceSensor::factory()->create(['device_id' => $device->id, 'location_id' => $location->id, 'channel_number' => 2, 'sensor_type' => 'temperature']);
    SensorReading::factory()->create(['device_sensor_id' => $soil->id, 'moisture_value' => 52, 'recorded_at' => now()->subMinutes(5)]);
    SensorReading::factory()->create(['device_sensor_id' => $air->id, 'moisture_value' => null, 'temperature' => 29, 'recorded_at' => now()]);

    $summary = FarmLocation::withSummary()->find($location->id)->summary();

    expect((float) $summary['moisture'])->toBe(52.0)
        ->and($summary['status'])->not->toBe('unknown');
});

test('farm admin updates the farm profile', function () {
    $this->actingAs($this->user)->put(route('farm.profile.update'), [
        'name' => 'Renamed Farm',
        'timezone' => 'Asia/Manila',
        'latitude' => 6.1164,
        'longitude' => 125.1716,
    ])->assertSessionHasNoErrors();

    expect($this->farm->fresh()->name)->toBe('Renamed Farm');
});
