<?php

use App\Enums\IrrigationMode;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\DeviceSensor;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use App\Models\User;
use App\Models\WateringLog;
use App\Models\WateringSchedule;
use App\Models\WeatherRecord;
use App\Services\WateringService;

beforeEach(function () {
    $this->farm = Farm::factory()->create();
    $this->user = User::factory()->farmAdmin()->create(['farm_id' => $this->farm->id]);
    $this->device = Device::factory()->online()->create(['farm_id' => $this->farm->id]);
    $this->zone = FarmLocation::factory()->create(['farm_id' => $this->farm->id, 'irrigation_mode' => 'manual']);
    $this->zone->irrigationSetting()->create(['dry_threshold' => 40, 'wet_threshold' => 60, 'max_runtime_seconds' => 600]);
    DeviceSensor::factory()->create(['device_id' => $this->device->id, 'location_id' => $this->zone->id, 'channel_number' => 2]);
});

test('farm admin starts manual watering', function () {
    $this->actingAs($this->user)
        ->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5])
        ->assertRedirect()->assertSessionHas('success');

    $command = DeviceCommand::sole();
    expect($command->payload['duration_seconds'])->toBe(300)
        ->and($command->payload['trigger'])->toBe('manual')
        ->and($command->issued_by)->toBe($this->user->id);
});

test('manual watering asks for confirmation when rain is forecast and honours the override', function () {
    WeatherRecord::factory()->create(['farm_id' => $this->farm->id, 'recorded_at' => now()->addHour()->startOfHour(), 'rainfall' => 6, 'rain_probability' => 95]);

    $this->actingAs($this->user)
        ->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5])
        ->assertSessionHasErrors('rain');
    expect(DeviceCommand::count())->toBe(0);

    $this->actingAs($this->user)
        ->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5, 'override_rain' => true])
        ->assertSessionHasNoErrors();
    expect(DeviceCommand::sole()->payload['reason'])->toContain('overridden');
});

test('manual watering is refused when the controller is offline, the zone is busy or off', function () {
    $this->device->update(['last_seen_at' => now()->subHour()]);
    $this->actingAs($this->user)->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5])
        ->assertSessionHasErrors(['watering' => 'The ESP32 controller is offline. Try again once it reconnects.']);

    $this->device->update(['last_seen_at' => now()]);
    WateringLog::factory()->running()->create(['location_id' => $this->zone->id]);
    $this->actingAs($this->user)->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5])
        ->assertSessionHasErrors(['watering' => 'This zone is already watering.']);

    $this->zone->update(['irrigation_mode' => 'off']);
    $this->actingAs($this->user)->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5])
        ->assertSessionHasErrors('watering');

    expect(DeviceCommand::count())->toBe(0);
});

test('duration is validated', function () {
    $this->actingAs($this->user)->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 90])
        ->assertSessionHasErrors('duration_minutes');
});

test('farm admin stops a running zone', function () {
    WateringLog::factory()->running()->create(['location_id' => $this->zone->id]);

    $this->actingAs($this->user)->delete(route('farm.locations.watering.stop', $this->zone))->assertSessionHas('success');

    expect(DeviceCommand::sole()->command_type)->toBe(DeviceCommand::TYPE_VALVE_CLOSE);
});

test('a run that is stopped early or times out frees the zone for the next run', function () {
    $watering = app(WateringService::class);

    $open = $watering->open($this->zone, 300, IrrigationMode::Manual, $this->user);
    $watering->acknowledge($open, DeviceCommand::STATUS_ACKNOWLEDGED);
    $watering->acknowledge($watering->close($this->zone), DeviceCommand::STATUS_COMPLETED);

    expect($watering->isBusy($this->zone))->toBeFalse()
        ->and($open->fresh()->status)->toBe(DeviceCommand::STATUS_COMPLETED);

    $timedOut = $watering->open($this->zone, 300, IrrigationMode::Manual, $this->user);
    $watering->acknowledge($timedOut, DeviceCommand::STATUS_ACKNOWLEDGED);
    $this->travel(20)->minutes();
    $watering->housekeep();

    expect($watering->isBusy($this->zone))->toBeFalse()
        ->and(WateringLog::latest('id')->first()->status)->toBe(WateringLog::STATUS_TIMED_OUT);
});

test('another farm cannot control this zone and system admins cannot water', function () {
    $stranger = User::factory()->farmAdmin()->create(['farm_id' => Farm::factory()->create()->id]);
    $sysadmin = User::factory()->systemAdmin()->create();

    $this->actingAs($stranger)->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5])->assertForbidden();
    $this->actingAs($stranger)->delete(route('farm.locations.watering.stop', $this->zone))->assertForbidden();
    $this->actingAs($sysadmin)->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5])->assertForbidden();
});

test('accepting a recommendation starts the suggested run', function () {
    $recommendation = IrrigationRecommendation::factory()->create(['location_id' => $this->zone->id, 'duration_seconds' => 420]);

    $this->actingAs($this->user)->put(route('farm.recommendations.update', $recommendation), ['status' => 'accepted'])
        ->assertSessionHas('success');

    expect($recommendation->fresh()->status)->toBe(IrrigationRecommendation::STATUS_ACCEPTED)
        ->and(DeviceCommand::sole()->payload)->toMatchArray(['duration_seconds' => 420, 'trigger' => 'recommendation']);

    $this->actingAs($this->user)->put(route('farm.recommendations.update', $recommendation), ['status' => 'dismissed'])
        ->assertSessionHasErrors('recommendation');
});

test('dismissing a recommendation sends nothing to the device', function () {
    $recommendation = IrrigationRecommendation::factory()->create(['location_id' => $this->zone->id]);

    $this->actingAs($this->user)->put(route('farm.recommendations.update', $recommendation), ['status' => 'dismissed']);

    expect($recommendation->fresh()->status)->toBe(IrrigationRecommendation::STATUS_DISMISSED)
        ->and(DeviceCommand::count())->toBe(0);
});

test('recommendations of another farm are not found', function () {
    $foreign = IrrigationRecommendation::factory()->create();

    $this->actingAs($this->user)->put(route('farm.recommendations.update', $foreign), ['status' => 'dismissed'])->assertNotFound();
});

test('farm admin manages schedules for a zone', function () {
    $this->actingAs($this->user)->post(route('farm.locations.schedules.store', $this->zone), [
        'start_time' => '05:30', 'duration_minutes' => 8, 'days_of_week' => [5, 1, 3], 'enabled' => true,
    ])->assertSessionHasNoErrors();

    $schedule = WateringSchedule::sole();
    expect($schedule->start_time)->toBe('05:30:00')
        ->and($schedule->duration_seconds)->toBe(480)
        ->and($schedule->days_of_week)->toBe([1, 3, 5]);

    $this->actingAs($this->user)->put(route('farm.locations.schedules.update', [$this->zone, $schedule]), [
        'start_time' => '18:00', 'duration_minutes' => 4, 'days_of_week' => [7], 'enabled' => false,
    ])->assertSessionHasNoErrors();
    expect($schedule->fresh()->enabled)->toBeFalse();

    $this->actingAs($this->user)->delete(route('farm.locations.schedules.destroy', [$this->zone, $schedule]));
    expect(WateringSchedule::count())->toBe(0);
});

test('schedule input is validated and scoped to the farm', function () {
    $this->actingAs($this->user)->post(route('farm.locations.schedules.store', $this->zone), [
        'start_time' => '25:00', 'duration_minutes' => 0, 'days_of_week' => [8],
    ])->assertSessionHasErrors(['start_time', 'duration_minutes', 'days_of_week.0']);

    $foreignZone = FarmLocation::factory()->create();
    $this->actingAs($this->user)->post(route('farm.locations.schedules.store', $foreignZone), [
        'start_time' => '06:00', 'duration_minutes' => 5, 'days_of_week' => [1],
    ])->assertForbidden();
});
