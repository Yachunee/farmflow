<?php

use App\Models\Farm;
use App\Models\User;
use App\Models\WeatherRecord;
use App\Services\WeatherService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

/**
 * Fake Open-Meteo hourly payload from yesterday through 7 days ahead.
 *
 * @param  callable(int): array{rain?: float, probability?: float, temperature?: float}  $hour  hours offset from now => values
 */
function fakeOpenMeteo(?callable $hour = null): void
{
    Http::fake(['api.open-meteo.com/*' => Http::response(openMeteoPayload($hour))]);
}

/**
 * @param  callable(int): array{rain?: float, probability?: float, temperature?: float}|null  $hour
 * @return array{hourly: array<string, list<mixed>>}
 */
function openMeteoPayload(?callable $hour = null): array
{
    $hour ??= fn (int $offset) => [];
    $start = now()->utc()->startOfHour()->subDay();
    $offsets = range(-24, 167);

    $values = array_map(fn (int $offset) => $hour($offset) + ['rain' => 0.0, 'probability' => 5.0, 'temperature' => 28.0], $offsets);

    return ['hourly' => [
        'time' => array_map(fn (int $index) => $start->addHours($index)->format('Y-m-d\TH:i'), array_keys($offsets)),
        'temperature_2m' => array_column($values, 'temperature'),
        'relative_humidity_2m' => array_fill(0, count($offsets), 75),
        'precipitation' => array_column($values, 'rain'),
        'precipitation_probability' => array_column($values, 'probability'),
        'et0_fao_evapotranspiration' => array_fill(0, count($offsets), 0.2),
        'weather_code' => array_fill(0, count($offsets), 2),
        'wind_speed_10m' => array_fill(0, count($offsets), 9.5),
    ]];
}

beforeEach(function () {
    $this->freezeTime();
    $this->farm = Farm::factory()->create(['latitude' => 6.1164, 'longitude' => 125.1716, 'timezone' => 'Asia/Manila']);
    $this->service = app(WeatherService::class);
});

test('fetch stores hourly records with the farm coordinates and refetching updates in place', function () {
    fakeOpenMeteo();

    expect($this->service->fetch($this->farm))->toBe(192);
    $this->service->fetch($this->farm);

    Http::assertSent(fn (Request $request) => $request['latitude'] === 6.1164
        && $request['models'] === 'best_match'
        && str_contains($request['hourly'], 'et0_fao_evapotranspiration'));

    expect(WeatherRecord::where('farm_id', $this->farm->id)->count())->toBe(192)
        ->and(WeatherRecord::where('is_forecast', true)->count())->toBe(167)
        ->and($this->service->isStale($this->farm))->toBeFalse();
});

test('outlook flags rain expected within the lookahead window', function () {
    fakeOpenMeteo(fn (int $offset) => $offset === 3 ? ['rain' => 4.5, 'probability' => 90] : []);
    $this->service->fetch($this->farm);

    $outlook = $this->service->outlook($this->farm);

    expect($outlook['available'])->toBeTrue()
        ->and($outlook['rain_expected'])->toBeTrue()
        ->and($outlook['rain_mm'])->toBe(4.5)
        ->and($outlook['max_probability'])->toBe(90.0);
});

test('rain beyond the lookahead window does not count', function () {
    fakeOpenMeteo(fn (int $offset) => $offset === 30 ? ['rain' => 10, 'probability' => 95] : []);
    $this->service->fetch($this->farm);

    expect($this->service->outlook($this->farm)['rain_expected'])->toBeFalse();
});

test('no stored forecast means no rain delay', function () {
    $outlook = $this->service->outlook($this->farm);

    expect($outlook['available'])->toBeFalse()
        ->and($outlook['rain_expected'])->toBeFalse()
        ->and($outlook['stale'])->toBeTrue();
});

test('frost, heat and heavy rain produce warnings', function () {
    fakeOpenMeteo(fn (int $offset) => match (true) {
        $offset === 5 => ['temperature' => 1.0],
        $offset === 10 => ['temperature' => 37.0],
        $offset >= 20 && $offset < 24 => ['rain' => 8.0, 'probability' => 100],
        default => [],
    });
    $this->service->fetch($this->farm);

    expect(collect($this->service->warnings($this->farm))->pluck('type')->all())->toBe(['frost', 'heat', 'heavy_rain']);
});

test('the forecast goes stale when it has not refreshed for hours', function () {
    fakeOpenMeteo();
    $this->service->fetch($this->farm);

    $this->travel(4)->hours();

    expect($this->service->isStale($this->farm))->toBeTrue();
});

test('a failed API call keeps the last forecast and the command reports it', function () {
    Http::fake(['api.open-meteo.com/*' => Http::sequence()->push(openMeteoPayload())->whenEmpty(Http::response('down', 503))]);
    $this->service->fetch($this->farm);

    $this->artisan('farmflow:fetch-weather')->expectsOutputToContain($this->farm->name)->assertFailed();

    expect(WeatherRecord::count())->toBe(192);
});

test('farms without coordinates are skipped by the command', function () {
    fakeOpenMeteo();
    Farm::factory()->create(['latitude' => null, 'longitude' => null]);

    $this->artisan('farmflow:fetch-weather')->assertSuccessful();

    expect(WeatherRecord::distinct()->pluck('farm_id')->all())->toBe([$this->farm->id]);
});

test('farm admin sees the weather page and can refresh it', function () {
    fakeOpenMeteo(fn (int $offset) => $offset === 2 ? ['rain' => 3.0, 'probability' => 80] : []);
    $user = User::factory()->farmAdmin()->create(['farm_id' => $this->farm->id]);

    $this->actingAs($user)->post(route('farm.weather.refresh'))->assertRedirect()->assertSessionHas('success');

    $this->actingAs($user)->get(route('farm.weather.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('farm/weather')
            ->where('hasCoordinates', true)
            ->where('outlook.rain_expected', true)
            ->has('hourly', 49)
            ->has('daily')
            ->whereNot('current', null));
});

test('a failed manual refresh shows an error instead of crashing', function () {
    Http::fake(['api.open-meteo.com/*' => Http::response('down', 500)]);
    $user = User::factory()->farmAdmin()->create(['farm_id' => $this->farm->id]);

    $this->actingAs($user)->post(route('farm.weather.refresh'))->assertRedirect()->assertSessionHas('error');
});
