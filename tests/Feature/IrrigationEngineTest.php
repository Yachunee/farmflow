<?php

use App\Enums\IrrigationMode;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\DeviceSensor;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use App\Models\SensorReading;
use App\Models\WateringLog;
use App\Models\WateringSchedule;
use App\Models\WeatherRecord;
use App\Services\IrrigationEngine;
use Carbon\CarbonImmutable;

/**
 * A zone wired to one ESP32 channel with a fresh soil reading.
 *
 * @param  array{moisture?: float, mode?: IrrigationMode, online?: bool, weather_aware?: bool, reading_age_minutes?: int}  $options
 */
function makeZone(array $options = []): FarmLocation
{
    $farm = Farm::factory()->create(['timezone' => 'Asia/Manila']);
    $device = Device::factory()->create(['farm_id' => $farm->id, 'last_seen_at' => ($options['online'] ?? true) ? now() : now()->subHour()]);
    $location = FarmLocation::factory()->create(['farm_id' => $farm->id, 'irrigation_mode' => $options['mode'] ?? IrrigationMode::Auto]);
    $location->irrigationSetting()->create([
        'dry_threshold' => 40,
        'wet_threshold' => 60,
        'max_runtime_seconds' => 600,
        'weather_aware' => $options['weather_aware'] ?? true,
    ]);
    $sensor = DeviceSensor::factory()->create(['device_id' => $device->id, 'location_id' => $location->id, 'channel_number' => 1]);
    SensorReading::factory()->create([
        'device_sensor_id' => $sensor->id,
        'moisture_value' => $options['moisture'] ?? 30,
        'recorded_at' => now()->subMinutes($options['reading_age_minutes'] ?? 2),
    ]);

    return $location->fresh();
}

function forecastRain(Farm $farm, float $mm = 5, float $probability = 90): void
{
    WeatherRecord::factory()->create([
        'farm_id' => $farm->id, 'recorded_at' => now()->addHours(2)->startOfHour(),
        'rainfall' => $mm, 'rain_probability' => $probability, 'et0_mm' => 0.1, 'is_forecast' => true,
    ]);
}

beforeEach(function () {
    $this->freezeTime();
    $this->engine = app(IrrigationEngine::class);
});

test('auto zone that is dry with no rain forecast is watered', function () {
    $zone = makeZone(['moisture' => 30]);

    expect($this->engine->evaluate($zone)['action'])->toBe(IrrigationEngine::ACTION_WATER);

    $command = DeviceCommand::sole();
    expect($command->command_type)->toBe(DeviceCommand::TYPE_VALVE_OPEN)
        ->and($command->payload['trigger'])->toBe('auto')
        ->and($command->payload['duration_seconds'])->toBeBetween(60, 600)
        ->and(IrrigationRecommendation::sole()->status)->toBe(IrrigationRecommendation::STATUS_AUTO_APPLIED);
});

test('rain in the forecast delays watering and records the water saved', function () {
    $zone = makeZone(['moisture' => 30]);
    forecastRain($zone->farm);

    expect($this->engine->evaluate($zone)['action'])->toBe(IrrigationEngine::ACTION_RAIN_DELAY);

    $recommendation = IrrigationRecommendation::sole();
    expect(DeviceCommand::count())->toBe(0)
        ->and($recommendation->recommendation)->toBe(IrrigationRecommendation::TYPE_RAIN_DELAY)
        ->and($recommendation->water_liters)->toBeGreaterThan(0.0)
        ->and($recommendation->reason)->toContain('5 mm');
});

test('zones that are not weather aware water even when rain is forecast', function () {
    $zone = makeZone(['moisture' => 30, 'weather_aware' => false]);
    forecastRain($zone->farm);

    expect($this->engine->evaluate($zone)['action'])->toBe(IrrigationEngine::ACTION_WATER);
});

test('manual zones get one pending recommendation instead of a command', function () {
    $zone = makeZone(['moisture' => 30, 'mode' => IrrigationMode::Manual]);

    $this->engine->evaluate($zone);
    $this->engine->evaluate($zone->fresh());

    expect(DeviceCommand::count())->toBe(0)
        ->and(IrrigationRecommendation::pending()->count())->toBe(1);
});

test('an offline controller produces an offline notice and no command', function () {
    $zone = makeZone(['moisture' => 30, 'online' => false]);

    expect($this->engine->evaluate($zone)['action'])->toBe(IrrigationEngine::ACTION_OFFLINE)
        ->and(DeviceCommand::count())->toBe(0)
        ->and(IrrigationRecommendation::sole()->recommendation)->toBe(IrrigationRecommendation::TYPE_DEVICE_OFFLINE);
});

test('zones that are off or have only old readings are left alone', function () {
    $off = makeZone(['moisture' => 10, 'mode' => IrrigationMode::Off]);
    $stale = makeZone(['moisture' => 10, 'reading_age_minutes' => 120]);

    expect($this->engine->evaluate($off)['action'])->toBe(IrrigationEngine::ACTION_NONE)
        ->and($this->engine->evaluate($stale)['action'])->toBe(IrrigationEngine::ACTION_NONE)
        ->and(DeviceCommand::count())->toBe(0);
});

test('a running zone is stopped once the soil reaches the wet threshold', function () {
    $zone = makeZone(['moisture' => 62]);
    WateringLog::factory()->running()->create(['location_id' => $zone->id]);

    expect($this->engine->evaluate($zone)['action'])->toBe(IrrigationEngine::ACTION_STOP)
        ->and(DeviceCommand::sole()->command_type)->toBe(DeviceCommand::TYPE_VALVE_CLOSE);
});

test('switching a watering zone off closes the valve', function () {
    $zone = makeZone(['moisture' => 30, 'mode' => IrrigationMode::Off]);
    WateringLog::factory()->running()->create(['location_id' => $zone->id]);

    expect($this->engine->evaluate($zone)['action'])->toBe(IrrigationEngine::ACTION_STOP);
});

test('soil back in range resolves pending notices', function () {
    $zone = makeZone(['moisture' => 50]);
    IrrigationRecommendation::factory()->create(['location_id' => $zone->id]);

    expect($this->engine->evaluate($zone)['action'])->toBe(IrrigationEngine::ACTION_OK)
        ->and(IrrigationRecommendation::sole()->status)->toBe(IrrigationRecommendation::STATUS_RESOLVED);
});

test('run length grows with dryness and evaporation and never exceeds the max runtime', function () {
    $zone = makeZone();
    $calm = ['et0_mm' => 0.0];

    $atThreshold = $this->engine->duration($zone, 40, $calm);
    $veryDry = $this->engine->duration($zone, 5, $calm);
    $hot = $this->engine->duration($zone, 40, ['et0_mm' => 4.0]);

    expect($atThreshold)->toBe(300)
        ->and($veryDry)->toBe(600)
        ->and($hot)->toBe(450)
        ->and($this->engine->duration($zone, 5, ['et0_mm' => 10.0]))->toBe(600);
});

test('a schedule fires once on its day at its local time', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 06:05', 'Asia/Manila')); // Monday
    $zone = makeZone(['moisture' => 45]);
    WateringSchedule::factory()->create(['location_id' => $zone->id, 'start_time' => '06:00:00', 'days_of_week' => [1], 'duration_seconds' => 240]);

    expect($this->engine->runDueSchedules())->toBe(1)
        ->and($this->engine->runDueSchedules())->toBe(0);

    $command = DeviceCommand::sole();
    expect($command->payload['trigger'])->toBe('schedule')
        ->and($command->payload['duration_seconds'])->toBe(240);
});

test('a schedule does not fire on other days or outside its window', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 06:05', 'Asia/Manila')); // Tuesday
    $zone = makeZone();
    WateringSchedule::factory()->create(['location_id' => $zone->id, 'start_time' => '06:00:00', 'days_of_week' => [1]]);
    WateringSchedule::factory()->create(['location_id' => $zone->id, 'start_time' => '05:00:00', 'days_of_week' => [2]]);

    expect($this->engine->runDueSchedules())->toBe(0);
});

test('a scheduled run is skipped when rain is forecast or the soil is already wet', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 06:05', 'Asia/Manila'));
    $rainy = makeZone(['moisture' => 45]);
    forecastRain($rainy->farm);
    $wet = makeZone(['moisture' => 70]);
    WateringSchedule::factory()->create(['location_id' => $rainy->id, 'start_time' => '06:00:00', 'days_of_week' => [1]]);
    WateringSchedule::factory()->create(['location_id' => $wet->id, 'start_time' => '06:00:00', 'days_of_week' => [1]]);

    $this->engine->runDueSchedules();

    expect(DeviceCommand::count())->toBe(0)
        ->and(IrrigationRecommendation::where('location_id', $rainy->id)->value('recommendation'))->toBe(IrrigationRecommendation::TYPE_RAIN_DELAY)
        ->and(IrrigationRecommendation::where('location_id', $wet->id)->value('recommendation'))->toBe(IrrigationRecommendation::TYPE_SCHEDULE_SKIPPED);
});

test('the tick expires unfetched commands and times out silent runs', function () {
    $zone = makeZone(['moisture' => 50]);
    $device = Device::sole();
    DeviceCommand::factory()->create(['device_id' => $device->id, 'expires_at' => now()->subMinute()]);
    $log = WateringLog::factory()->create(['location_id' => $zone->id, 'start_time' => now()->subHour(), 'end_time' => null, 'status' => 'running']);

    $this->artisan('farmflow:run-irrigation')->assertSuccessful();

    expect(DeviceCommand::sole()->status)->toBe(DeviceCommand::STATUS_EXPIRED)
        ->and($log->fresh()->status)->toBe(WateringLog::STATUS_TIMED_OUT)
        ->and($log->fresh()->end_time)->not->toBeNull();
});

test('new readings that hit the wet threshold close the valve right away', function () {
    $zone = makeZone(['moisture' => 50]);
    $device = Device::sole();
    $token = $device->issueToken();
    $device->save();
    WateringLog::factory()->running()->create(['location_id' => $zone->id]);

    $this->withToken($token)->postJson('/api/v1/device/readings', ['readings' => [['channel' => 1, 'value' => 65]]])->assertCreated();

    expect(DeviceCommand::sole()->command_type)->toBe(DeviceCommand::TYPE_VALVE_CLOSE);
});
