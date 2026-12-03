<?php

use App\Enums\IrrigationMode;
use App\Models\Crop;
use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\SensorReading;
use App\Models\User;
use App\Models\WeatherRecord;
use App\Services\FarmSetup;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->systemAdmin()->create(['farm_id' => null]);
});

test('system admin creates a farm and its first forecast is pulled', function () {
    Http::fake(['api.open-meteo.com/*' => Http::response(['hourly' => [
        'time' => [now()->utc()->format('Y-m-d\TH:00')],
        'temperature_2m' => [28], 'relative_humidity_2m' => [70], 'precipitation' => [0],
        'precipitation_probability' => [10], 'et0_fao_evapotranspiration' => [0.2], 'weather_code' => [1], 'wind_speed_10m' => [8],
    ]])]);

    $this->actingAs($this->admin)->post(route('admin.farms.store'), [
        'name' => 'North Farm', 'latitude' => 7.07, 'longitude' => 125.61, 'timezone' => 'Asia/Manila',
    ])->assertSessionHasNoErrors();

    $farm = Farm::where('name', 'North Farm')->sole();
    expect($farm->weatherRecords()->count())->toBe(1);
});

test('a farm needs coordinates and a valid timezone', function () {
    $this->actingAs($this->admin)->post(route('admin.farms.store'), ['name' => 'X', 'timezone' => 'Mars/Base'])
        ->assertSessionHasErrors(['latitude', 'longitude', 'timezone']);
});

test('farm creation still succeeds when the weather service is down', function () {
    Http::fake(['api.open-meteo.com/*' => Http::response('down', 503)]);

    $this->actingAs($this->admin)->post(route('admin.farms.store'), [
        'name' => 'South Farm', 'latitude' => 6.1, 'longitude' => 125.1, 'timezone' => 'Asia/Manila',
    ])->assertSessionHasNoErrors();

    expect(Farm::where('name', 'South Farm')->exists())->toBeTrue();
});

test('farm admins and devices are assigned to the chosen farm', function () {
    $farm = Farm::factory()->create();
    Farm::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Ana', 'email' => 'ana@example.com', 'status' => 'active', 'password' => 'S3cure-pass!', 'farm_id' => $farm->id,
    ])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post(route('admin.devices.store'), [
        'device_code' => 'ESP32-200', 'name' => 'North controller', 'status' => 'active', 'farm_id' => $farm->id,
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'ana@example.com')->value('farm_id'))->toBe($farm->id)
        ->and(Device::where('device_code', 'ESP32-200')->value('farm_id'))->toBe($farm->id);

    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'No Farm', 'email' => 'nofarm@example.com', 'status' => 'active', 'password' => 'S3cure-pass!',
    ])->assertSessionHasErrors('farm_id');
});

test('farm admins cannot manage farms', function () {
    $user = User::factory()->farmAdmin()->create(['farm_id' => Farm::factory()]);

    $this->actingAs($user)->get(route('admin.farms.index'))->assertForbidden();
});

test('an account without a farm sees the unassigned page instead of an error', function () {
    $user = User::factory()->farmAdmin()->create(['farm_id' => null]);

    foreach ([route('farm.dashboard'), route('farm.locations.index'), route('farm.weather.index')] as $url) {
        $this->actingAs($user)->get($url)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('farm/unassigned'));
    }

    $this->actingAs($user)->post(route('farm.locations.store'), ['name' => 'Z', 'code' => 'Z1'])->assertOk();
    expect(FarmLocation::count())->toBe(0);
});

test('the setup checklist tracks onboarding from empty farm to watering', function () {
    $farm = Farm::factory()->create(['latitude' => null, 'longitude' => null]);
    $setup = app(FarmSetup::class);
    $done = fn () => collect($setup->checklist($farm->fresh()))->where('done', true)->pluck('key')->all();

    expect($done())->toBe([]);

    $farm->update(['latitude' => 6.1, 'longitude' => 125.1]);
    $zone = FarmLocation::factory()->create(['farm_id' => $farm->id, 'irrigation_mode' => IrrigationMode::Manual]);
    $zone->locationCrops()->create(['crop_id' => Crop::factory()->create()->id, 'is_active' => true]);
    $device = Device::factory()->create(['farm_id' => $farm->id]);
    $sensor = DeviceSensor::factory()->create(['device_id' => $device->id, 'location_id' => $zone->id]);

    expect($done())->toBe(['profile', 'zones', 'crops', 'controller']);

    SensorReading::factory()->create(['device_sensor_id' => $sensor->id]);
    WeatherRecord::factory()->create(['farm_id' => $farm->id]);
    $zone->update(['irrigation_mode' => IrrigationMode::Auto]);

    expect($done())->toHaveCount(7)
        ->and($setup->progress($farm->fresh()))->toBe(['done' => 7, 'total' => 7]);
});

test('the farm dashboard shows the checklist and the admin farms page shows progress', function () {
    $farm = Farm::factory()->create();
    $user = User::factory()->farmAdmin()->create(['farm_id' => $farm->id]);

    $this->actingAs($user)->get(route('farm.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('setup', 7));

    $this->actingAs($this->admin)->get(route('admin.farms.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->component('admin/farms/index')->has('farms', 1)->where('farms.0.setup.total', 7));
});
