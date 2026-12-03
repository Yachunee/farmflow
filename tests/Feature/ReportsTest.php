<?php

use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use App\Models\SensorReading;
use App\Models\User;
use App\Models\WateringLog;
use App\Models\WeatherRecord;
use Carbon\CarbonImmutable;

beforeEach(function () {
    // 18:00 in Manila (UTC+8), the farm factory's timezone.
    $this->travelTo(CarbonImmutable::parse('2026-12-04 10:00:00', 'UTC'));

    $this->farm = Farm::factory()->create(['timezone' => 'Asia/Manila']);
    $this->user = User::factory()->farmAdmin()->create(['farm_id' => $this->farm->id]);
    $device = Device::factory()->online()->create(['farm_id' => $this->farm->id]);
    $this->north = FarmLocation::factory()->create(['farm_id' => $this->farm->id, 'name' => 'North']);
    $this->south = FarmLocation::factory()->create(['farm_id' => $this->farm->id, 'name' => '=South']);
    $this->northSensor = DeviceSensor::factory()->create(['device_id' => $device->id, 'location_id' => $this->north->id, 'channel_number' => 1]);

    $run = fn (FarmLocation $zone, string $start, float $liters, string $trigger) => WateringLog::factory()->create([
        'location_id' => $zone->id,
        'start_time' => CarbonImmutable::parse($start, 'UTC'),
        'end_time' => CarbonImmutable::parse($start, 'UTC')->addMinutes(5),
        'water_volume_liters' => $liters,
        'trigger' => $trigger,
        'triggered_by' => $trigger === 'manual' ? $this->user->id : null,
    ]);

    // 2026-12-03 17:00 UTC is already 2026-12-04 01:00 on the farm.
    $run($this->north, '2026-12-03 17:00:00', 40, 'auto');
    $run($this->north, '2026-12-01 02:00:00', 40, 'manual');
    $run($this->south, '2026-12-02 02:00:00', 24, 'schedule');
    $run($this->north, '2026-10-01 02:00:00', 999, 'auto');

    IrrigationRecommendation::factory()->create(['location_id' => $this->north->id, 'recommendation' => 'rain_delay', 'water_liters' => 32, 'status' => 'dismissed']);
    IrrigationRecommendation::factory()->create(['location_id' => $this->south->id, 'recommendation' => 'schedule_skipped', 'water_liters' => 16, 'status' => 'resolved']);
    // The farmer overrode this rain delay and watered anyway: nothing was saved.
    IrrigationRecommendation::factory()->create(['location_id' => $this->north->id, 'recommendation' => 'rain_delay', 'water_liters' => 50, 'status' => 'accepted']);
    IrrigationRecommendation::factory()->create(['location_id' => $this->north->id, 'recommendation' => 'device_offline', 'water_liters' => 70, 'status' => 'pending']);

    WeatherRecord::factory()->create(['farm_id' => $this->farm->id, 'recorded_at' => now()->subHours(3), 'rainfall' => 3, 'et0_mm' => 1.5]);
    WeatherRecord::factory()->create(['farm_id' => $this->farm->id, 'recorded_at' => now()->subHours(2), 'rainfall' => 0, 'et0_mm' => 2.5]);
    // Forecast hours have not happened yet and are left out of the balance.
    WeatherRecord::factory()->create(['farm_id' => $this->farm->id, 'recorded_at' => now()->addHours(3), 'rainfall' => 20, 'et0_mm' => 1]);

    SensorReading::factory()->create(['device_sensor_id' => $this->northSensor->id, 'moisture_value' => 30, 'recorded_at' => now()->subHours(4)]);
    SensorReading::factory()->create(['device_sensor_id' => $this->northSensor->id, 'moisture_value' => 50, 'recorded_at' => now()->subHours(1)]);
});

test('report totals water used, water saved and the rain / ET0 balance', function () {
    $props = $this->actingAs($this->user)->get(route('farm.reports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('farm/reports'))
        ->viewData('page')['props'];

    expect($props['filters'])->toEqual(['location_id' => null, 'from' => '2026-11-05', 'to' => '2026-12-04', 'trigger' => null])
        ->and($props['report']['totals'])->toEqual([
            'runs' => 3, 'liters' => 104, 'minutes' => 15,
            'saved_rain' => 32, 'saved_soil' => 16, 'saved' => 48,
            'rain_mm' => 3, 'et0_mm' => 4, 'balance_mm' => -1,
        ])
        ->and(collect($props['report']['zones'])->keyBy('name')->map(fn ($zone) => [$zone['runs'], $zone['liters'], $zone['saved'], $zone['moisture']])->all())
        ->toEqual(['=South' => [1, 24, 16, null], 'North' => [2, 80, 32, 40]])
        ->and(collect($props['report']['triggers'])->pluck('liters', 'trigger')->all())->toEqual(['auto' => 40, 'manual' => 40, 'schedule' => 24])
        ->and($props['report']['daily'])->toHaveCount(30)
        ->and(collect($props['report']['daily'])->firstWhere('date', '2026-12-04'))
        ->toEqual(['date' => '2026-12-04', 'liters' => 40, 'saved' => 48, 'rain_mm' => 3, 'et0_mm' => 4, 'moisture' => 40])
        ->and(collect($props['report']['weekly'])->sum('liters'))->toEqual(104)
        ->and($props['runs'])->toHaveCount(3)
        ->and($props['runs'][0]['zone'])->toBe('North');
});

test('report filters by zone, trigger and date range', function () {
    $props = $this->actingAs($this->user)
        ->get(route('farm.reports.index', ['location_id' => $this->north->id, 'trigger' => 'manual', 'from' => '2026-11-30', 'to' => '2026-12-02']))
        ->assertOk()
        ->viewData('page')['props'];

    expect($props['report']['totals']['runs'])->toBe(1)
        ->and($props['report']['totals']['liters'])->toEqual(40)
        ->and($props['report']['zones'])->toHaveCount(1)
        ->and($props['report']['daily'])->toHaveCount(3)
        ->and($props['runs'][0]['by'])->toBe($this->user->name);
});

test('report rejects another farm\'s zone and invalid ranges', function () {
    $otherZone = FarmLocation::factory()->create();

    $this->actingAs($this->user)->get(route('farm.reports.index', ['location_id' => $otherZone->id]))->assertSessionHasErrors('location_id');
    $this->actingAs($this->user)->get(route('farm.reports.index', ['from' => '2026-12-04', 'to' => '2026-12-01']))->assertSessionHasErrors('to');
    $this->actingAs($this->user)->get(route('farm.reports.index', ['from' => '2025-01-01', 'to' => '2026-12-01']))->assertSessionHasErrors('to');
    $this->actingAs($this->user)->get(route('farm.reports.index', ['trigger' => 'magic']))->assertSessionHasErrors('trigger');
});

test('csv export streams every matching run in farm time and neutralises formulas', function () {
    WateringLog::factory()->create(['start_time' => now()->subDay()]);

    $response = $this->actingAs($this->user)->get(route('farm.reports.export'))->assertOk();
    $lines = array_values(array_filter(explode("\n", $response->streamedContent())));

    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->headers->get('content-disposition'))->toContain('watering-2026-11-05-to-2026-12-04.csv')
        ->and($lines)->toHaveCount(4)
        ->and($lines[0])->toStartWith('"Started (Asia/Manila)"')
        ->and($lines[1])->toStartWith('"2026-12-01 10:00"')
        ->and($response->streamedContent())->toContain("'=South")
        ->and($response->streamedContent())->not->toContain('999');
});

test('reports need the reports permission', function () {
    $this->get(route('farm.reports.index'))->assertRedirect(route('login'));

    $noRole = User::factory()->create(['farm_id' => $this->farm->id]);
    $this->actingAs($noRole)->get(route('farm.reports.index'))->assertForbidden();
    $this->actingAs($noRole)->get(route('farm.reports.export'))->assertForbidden();
});
