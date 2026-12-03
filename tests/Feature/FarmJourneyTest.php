<?php

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use App\Models\User;
use App\Models\WateringLog;
use App\Models\WateringSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Open-Meteo response for the next 7 days: dry by default; rain or frost over the next 24 hours when asked.
 *
 * @param  array{rain: float, probability: float, temperature: float}  $weather
 * @return array{hourly: array<string, list<mixed>>}
 */
function journeyForecast(array $weather): array
{
    $start = now()->utc()->startOfHour()->subDay();
    $hours = range(0, 191);
    $soon = fn (int $index) => $index >= 24 && $index < 48;

    return ['hourly' => [
        'time' => array_map(fn (int $index) => $start->addHours($index)->format('Y-m-d\TH:i'), $hours),
        'temperature_2m' => array_map(fn (int $index) => $soon($index) ? $weather['temperature'] : 28.0, $hours),
        'relative_humidity_2m' => array_fill(0, 192, 75),
        'precipitation' => array_map(fn (int $index) => $soon($index) ? $weather['rain'] : 0.0, $hours),
        'precipitation_probability' => array_map(fn (int $index) => $soon($index) ? $weather['probability'] : 5.0, $hours),
        'et0_fao_evapotranspiration' => array_fill(0, 192, 0.2),
        'weather_code' => array_fill(0, 192, 2),
        'wind_speed_10m' => array_fill(0, 192, 9.5),
    ]];
}

test('a partner farm goes from onboarding to day-to-day weather-aware irrigation', function () {
    $weather = ['rain' => 0.0, 'probability' => 5.0, 'temperature' => 28.0];
    Http::fake(['api.open-meteo.com/*' => function () use (&$weather) {
        return Http::response(journeyForecast($weather));
    }]);
    $setWeather = function (array $next) use (&$weather): void {
        $weather = [...$weather, ...$next];
        $this->artisan('farmflow:fetch-weather')->assertSuccessful();
    };

    // Friday 2026-12-04, 08:00 on the farm (Asia/Manila, UTC+8).
    $this->travelTo(CarbonImmutable::parse('2026-12-04 00:00:00', 'UTC'));
    $sysadmin = User::factory()->systemAdmin()->create();

    // 1. The System Administrator onboards the farm, its Farm Admin and its ESP32.
    $this->actingAs($sysadmin)->post(route('admin.farms.store'), [
        'name' => 'Green Valley', 'address' => 'Koronadal City', 'latitude' => 6.5, 'longitude' => 124.85, 'timezone' => 'Asia/Manila',
    ])->assertSessionHasNoErrors();
    $farm = Farm::where('name', 'Green Valley')->sole();

    Http::assertSent(fn (Request $request) => $request['latitude'] == 6.5 && $request['longitude'] == 124.85
        && ! str_contains($request->url(), $sysadmin->email));
    expect($farm->weatherRecords()->count())->toBe(192);

    $this->post(route('admin.users.store'), [
        'name' => 'Ana Cruz', 'email' => 'ana@greenvalley.test', 'status' => 'active', 'farm_id' => $farm->id,
        'password' => 'Secret-pass-123!', 'password_confirmation' => 'Secret-pass-123!',
    ])->assertSessionHasNoErrors();
    $this->post(route('admin.devices.store'), [
        'device_code' => 'GV-ESP32-01', 'name' => 'North controller', 'status' => 'active', 'farm_id' => $farm->id,
    ])->assertSessionHasNoErrors();
    $token = session('deviceToken');
    $device = Device::where('device_code', 'GV-ESP32-01')->sole();
    expect($device->api_token_hash)->toBe(hash('sha256', $token));

    $this->post(route('logout'));
    $this->assertGuest();

    // 2. The Farm Admin signs in and sees what is left to set up.
    $this->post(route('login'), ['email' => 'ana@greenvalley.test', 'password' => 'Secret-pass-123!']);
    $ana = User::where('email', 'ana@greenvalley.test')->sole();
    $this->assertAuthenticatedAs($ana);
    $this->get(route('dashboard'))->assertRedirect(route('farm.dashboard'));
    $setup = fn () => collect($this->actingAs($ana)->get(route('farm.dashboard'))->assertOk()->viewData('page')['props']['setup'])->pluck('done', 'key')->all();
    expect($setup())->toBe(['profile' => true, 'zones' => false, 'crops' => false, 'controller' => false, 'readings' => false, 'forecast' => true, 'irrigation' => false]);

    // 3. She adds a crop and an automatic, weather-aware zone.
    $this->post(route('farm.crops.store'), ['name' => 'Tomato', 'default_dry_threshold' => 40, 'default_wet_threshold' => 70])->assertSessionHasNoErrors();
    $this->post(route('farm.locations.store'), [
        'name' => 'North field', 'code' => 'NF', 'irrigation_mode' => 'auto', 'crop_id' => Crop::where('name', 'Tomato')->value('id'),
        'planting_date' => '2026-11-01', 'growth_stage' => 'Vegetative',
        'dry_threshold' => 40, 'wet_threshold' => 70, 'max_runtime_seconds' => 900, 'weather_aware' => true,
    ])->assertSessionHasNoErrors();
    $zone = FarmLocation::where('farm_id', $farm->id)->where('code', 'NF')->sole();

    // 4. The System Administrator wires channel 1 to the zone with its calibration (3000 dry, 1200 wet).
    $this->actingAs($sysadmin)->post(route('admin.devices.sensors.store', $device), [
        'channel_number' => 1, 'sensor_type' => 'soil_moisture', 'location_id' => $zone->id,
        'calibration_dry' => 3000, 'calibration_wet' => 1200, 'is_active' => true,
    ])->assertSessionHasNoErrors();

    $report = fn (int $raw) => $this->withToken($token)
        ->postJson(route('api.device.readings.store'), ['readings' => [['channel' => 1, 'raw' => $raw, 'temperature' => 27.5]]], ['X-Firmware-Version' => 'fw-1.4.0']);
    $poll = fn () => $this->withToken($token)->getJson(route('api.device.commands.index'))->assertOk()->json('commands');
    $ack = fn (int $id, string $status) => $this->withToken($token)->postJson(route('api.device.commands.ack', $id), ['status' => $status]);

    // 5. Dry soil and a dry forecast: the engine opens the valve on its own.
    $report(2700)->assertCreated()->assertJson(['stored' => 1]);
    expect($zone->readings()->sole()->moisture_value)->toEqual(16.67)
        ->and($device->fresh()->firmware_version)->toBe('fw-1.4.0')
        ->and($device->fresh()->isOnline())->toBeTrue();

    $commands = $poll();
    expect($commands)->toHaveCount(1)
        ->and($commands[0]['type'])->toBe('valve_open')
        ->and($commands[0]['payload']['trigger'])->toBe('auto')
        ->and($commands[0]['payload']['duration_seconds'])->toBeGreaterThan(0)->toBeLessThanOrEqual(900)
        ->and($poll())->toBeEmpty();
    $ack($commands[0]['id'], 'acknowledged')->assertOk();
    expect(WateringLog::sole()->status)->toBe('running');
    expect($setup())->each->toBeTrue();

    // 6. Five minutes later the soil is wet: the engine closes the valve and the log records the water used.
    $this->travel(5)->minutes();
    $report(1500)->assertCreated();
    $close = $poll();
    expect($close[0]['type'])->toBe('valve_close');
    $ack($close[0]['id'], 'completed')->assertOk();
    $firstRun = WateringLog::sole();
    expect($firstRun->status)->toBe('stopped')
        ->and((float) $firstRun->water_volume_liters)->toEqual(40.0);

    // 7. Rain moves in: dry soil no longer triggers watering, a rain-delay recommendation explains why.
    $this->travel(2)->hours();
    $setWeather(['rain' => 4.0, 'probability' => 90.0]);
    $report(2700)->assertCreated();
    expect($poll())->toBeEmpty();
    $delay = IrrigationRecommendation::where('recommendation', 'rain_delay')->sole();
    expect($delay->status)->toBe('pending')->and($delay->water_liters)->toBeGreaterThan(0);
    $this->actingAs($ana)->get(route('farm.dashboard'))->assertInertia(fn ($page) => $page
        ->where('weather.outlook.rain_expected', true)
        ->where('recommendations.0.type', 'rain_delay'));

    // 8. She starts a manual run anyway: the app warns about the rain first, then honours the override.
    $this->actingAs($ana)->post(route('farm.locations.watering.start', $zone), ['duration_minutes' => 3])->assertSessionHasErrors('rain');
    $this->actingAs($ana)->post(route('farm.locations.watering.start', $zone), ['duration_minutes' => 3, 'override_rain' => true])->assertSessionHasNoErrors();
    $manual = $poll()[0];
    expect($manual['payload']['trigger'])->toBe('manual');
    $ack($manual['id'], 'acknowledged')->assertOk();
    $this->travel(3)->minutes();
    $ack($manual['id'], 'completed')->assertOk();
    expect(WateringLog::latest('id')->first()->status)->toBe('completed');

    // 9. Schedules run in farm time: 06:00 on Saturdays and Sundays.
    $this->actingAs($ana)->post(route('farm.locations.schedules.store', $zone), ['start_time' => '06:00', 'duration_minutes' => 10, 'days_of_week' => [6, 7]])->assertSessionHasNoErrors();
    $schedule = WateringSchedule::sole();

    // Friday 06:05 UTC is 14:05 Friday on the farm: not due.
    $this->travelTo(CarbonImmutable::parse('2026-12-04 06:05:00', 'UTC'));
    $this->artisan('farmflow:run-irrigation')->assertSuccessful();
    expect($schedule->fresh()->last_run_at)->toBeNull();

    // Saturday 06:05 on the farm with rain still forecast: skipped, and counted as water saved.
    $this->travelTo(CarbonImmutable::parse('2026-12-04 22:05:00', 'UTC'));
    $setWeather(['rain' => 6.0, 'probability' => 95.0]);
    $this->artisan('farmflow:run-irrigation')->assertSuccessful();
    expect($schedule->fresh()->last_run_at)->not->toBeNull()
        ->and(IrrigationRecommendation::where('recommendation', 'rain_delay')->count())->toBe(2)
        ->and(DeviceCommand::where('status', 'pending')->count())->toBe(0);

    // Sunday 06:05 on the farm, dry again, soil in range: the schedule waters for 10 minutes.
    $this->travelTo(CarbonImmutable::parse('2026-12-05 22:05:00', 'UTC'));
    $setWeather(['rain' => 0.0, 'probability' => 5.0]);
    $report(2100)->assertCreated();
    $this->artisan('farmflow:run-irrigation')->assertSuccessful();
    $scheduled = $poll()[0];
    expect($scheduled['payload']['trigger'])->toBe('schedule')->and($scheduled['payload']['duration_seconds'])->toBe(600);
    $ack($scheduled['id'], 'acknowledged')->assertOk();
    $this->travel(10)->minutes();
    $ack($scheduled['id'], 'completed')->assertOk();

    // 10. A valve fault is reported back and shown on the dashboard.
    $report(2100)->assertCreated();
    $this->actingAs($ana)->post(route('farm.locations.watering.start', $zone), ['duration_minutes' => 2])->assertSessionHasNoErrors();
    $faulty = $poll()[0];
    $this->withToken($token)->postJson(route('api.device.commands.ack', $faulty['id']), ['status' => 'failed', 'message' => 'Valve stuck closed'])->assertOk();
    $this->actingAs($ana)->get(route('farm.dashboard'))->assertInertia(fn ($page) => $page->where('failedCommands.0.error', 'Valve stuck closed'));

    // 11. The controller drops off the network: dry soil raises a "device offline" recommendation instead of a command.
    $this->actingAs($ana)->put(route('farm.locations.update', $zone), [
        'name' => 'North field', 'code' => 'NF', 'irrigation_mode' => 'off', 'dry_threshold' => 40, 'wet_threshold' => 70, 'max_runtime_seconds' => 900, 'weather_aware' => true,
        'crop_id' => Crop::where('name', 'Tomato')->value('id'), 'planting_date' => '2026-11-01', 'growth_stage' => 'Vegetative',
    ])->assertSessionHasNoErrors();
    $report(2700)->assertCreated();
    $this->actingAs($ana)->put(route('farm.locations.update', $zone), [
        'name' => 'North field', 'code' => 'NF', 'irrigation_mode' => 'auto', 'dry_threshold' => 45, 'wet_threshold' => 70, 'max_runtime_seconds' => 900, 'weather_aware' => true,
        'crop_id' => Crop::where('name', 'Tomato')->value('id'), 'planting_date' => '2026-11-01', 'growth_stage' => 'Vegetative',
    ])->assertSessionHasNoErrors();
    $this->travel(5)->minutes();
    $commandsBefore = DeviceCommand::count();
    $this->artisan('farmflow:run-irrigation')->assertSuccessful();
    expect(DeviceCommand::count())->toBe($commandsBefore);
    $this->actingAs($ana)->get(route('farm.dashboard'))->assertInertia(fn ($page) => $page
        ->where('stats.deviceOnline', false)
        ->where('recommendations.0.type', 'device_offline'));

    // 12. A frost forecast raises a warning banner.
    $setWeather(['temperature' => 1.0]);
    $this->actingAs($ana)->get(route('farm.dashboard'))->assertInertia(fn ($page) => $page->where('weather.warnings.0.type', 'frost'));

    // 13. Reports add up the season: water used, and water saved by the two rain skips.
    $saved = (float) IrrigationRecommendation::where('recommendation', 'rain_delay')->sum('water_liters');
    $props = $this->actingAs($ana)->get(route('farm.reports.index'))->assertOk()->viewData('page')['props'];
    expect($props['report']['totals']['runs'])->toBe(WateringLog::count())
        ->and($props['report']['totals']['liters'])->toEqual(round((float) WateringLog::sum('water_volume_liters'), 1))
        ->and($props['report']['totals']['saved_rain'])->toEqual(round($saved, 1))
        ->and($props['report']['totals']['saved'])->toBeGreaterThan(0);
    $csv = $this->actingAs($ana)->get(route('farm.reports.export'))->assertOk()->streamedContent();
    expect(substr_count(trim($csv), "\n"))->toBe(WateringLog::count());

    // 14. Every person-initiated change is in the audit log.
    $this->actingAs($sysadmin)->post(route('admin.devices.token', $device))->assertRedirect();
    $newToken = session('deviceToken');
    expect(AuditLog::pluck('action')->unique()->values()->all())->toContain(
        'farm.created', 'user.created', 'device.registered', 'zone.created', 'sensor.added',
        'watering.started', 'schedule.created', 'zone.updated', 'device.token_rotated',
    );
    $thresholds = AuditLog::where('action', 'zone.updated')->latest('id')->first();
    expect($thresholds->user_id)->toBe($ana->id)->and($thresholds->changes['dry_threshold']['to'])->toEqual(45);
    $this->actingAs($ana)->get(route('audit.index'))->assertOk()->assertInertia(fn ($page) => $page->where('logs.data.0.action', 'device.token_rotated'));

    // 15. Security: the old token stops working, bad tokens are refused, other farms see nothing.
    $this->withToken($token)->getJson(route('api.device.commands.index'))->assertUnauthorized();
    $this->withToken('not-a-real-token')->getJson(route('api.device.commands.index'))->assertUnauthorized();
    $this->withToken($newToken)->getJson(route('api.device.commands.index'))->assertOk();

    $otherAdmin = User::factory()->farmAdmin()->create(['farm_id' => Farm::factory()->create()->id]);
    $this->actingAs($otherAdmin)->get(route('farm.locations.show', $zone))->assertForbidden();
    $this->actingAs($otherAdmin)->post(route('farm.locations.watering.start', $zone), ['duration_minutes' => 5])->assertForbidden();
    expect($this->actingAs($otherAdmin)->get(route('farm.reports.index'))->viewData('page')['props']['report']['totals']['runs'])->toBe(0);
    $this->actingAs($otherAdmin)->get(route('audit.index'))->assertInertia(fn ($page) => $page->where('logs.total', 0));

    // 16. Deactivating the Farm Admin ends her session and blocks sign-in.
    $this->actingAs($sysadmin)->put(route('admin.users.update', $ana), [
        'name' => $ana->name, 'email' => $ana->email, 'status' => 'inactive', 'farm_id' => $farm->id, 'password' => '',
    ])->assertSessionHasNoErrors();
    $this->actingAs($ana->fresh())->get(route('farm.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
    $this->post(route('login'), ['email' => 'ana@greenvalley.test', 'password' => 'Secret-pass-123!']);
    $this->assertGuest();
});
