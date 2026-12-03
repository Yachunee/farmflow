<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\WeatherRecord;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Open-Meteo hourly forecast per farm (best_match blends the best high-resolution national model
 * with ECMWF/GFS/ICON). Stored hourly in UTC; one row per farm per hour, refreshed in place.
 */
class WeatherService
{
    /** @var list<string> */
    private const HOURLY = [
        'temperature_2m',
        'relative_humidity_2m',
        'precipitation',
        'precipitation_probability',
        'et0_fao_evapotranspiration',
        'weather_code',
        'wind_speed_10m',
    ];

    /**
     * Pull yesterday plus the next 7 days and upsert them. Throws when the farm has no coordinates or the API fails,
     * leaving the last stored forecast in place.
     */
    public function fetch(Farm $farm): int
    {
        if ($farm->latitude === null || $farm->longitude === null) {
            throw new RuntimeException("Farm \"{$farm->name}\" has no coordinates; set them on the farm profile.");
        }

        $hourly = Http::baseUrl(config('services.open_meteo.url'))
            ->acceptJson()
            ->timeout(15)
            ->retry(2, 500)
            ->get('forecast', array_filter([
                'latitude' => (float) $farm->latitude,
                'longitude' => (float) $farm->longitude,
                'hourly' => implode(',', self::HOURLY),
                'past_days' => 1,
                'forecast_days' => 7,
                'timezone' => 'GMT',
                'models' => 'best_match',
                'apikey' => config('services.open_meteo.key'),
            ]))
            ->throw()
            ->json('hourly');

        if (! is_array($hourly['time'] ?? null) || $hourly['time'] === []) {
            throw new RuntimeException('Open-Meteo returned no hourly data.');
        }

        $now = CarbonImmutable::now();

        $rows = collect($hourly['time'])->map(function (string $time, int $index) use ($hourly, $farm, $now) {
            $at = CarbonImmutable::parse($time, 'UTC');

            return [
                'farm_id' => $farm->id,
                'recorded_at' => $at->format('Y-m-d H:i:s'),
                'temperature' => $hourly['temperature_2m'][$index] ?? null,
                'humidity' => $hourly['relative_humidity_2m'][$index] ?? null,
                'rainfall' => $hourly['precipitation'][$index] ?? null,
                'rain_probability' => $hourly['precipitation_probability'][$index] ?? null,
                'et0_mm' => $hourly['et0_fao_evapotranspiration'][$index] ?? null,
                'weather_code' => $hourly['weather_code'][$index] ?? null,
                'wind_speed' => $hourly['wind_speed_10m'][$index] ?? null,
                'is_forecast' => $at->greaterThan($now),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        WeatherRecord::upsert($rows->all(), ['farm_id', 'recorded_at'], [
            'temperature', 'humidity', 'rainfall', 'rain_probability', 'et0_mm', 'weather_code', 'wind_speed', 'is_forecast', 'updated_at',
        ]);

        return $rows->count();
    }

    public function lastFetchedAt(Farm $farm): ?CarbonImmutable
    {
        $value = $farm->weatherRecords()->max('updated_at');

        return $value ? CarbonImmutable::parse($value) : null;
    }

    public function isStale(Farm $farm): bool
    {
        $fetched = $this->lastFetchedAt($farm);

        return $fetched === null || $fetched->lessThan(now()->subHours((int) config('farmflow.weather.stale_after_hours')));
    }

    /**
     * What the next hours hold for irrigation decisions. With no stored forecast, `available` is false
     * and `rain_expected` is false, so watering still happens (fail open: crops over forecasts).
     *
     * @return array{available: bool, stale: bool, fetched_at: string|null, hours: int, rain_mm: float, max_probability: float, et0_mm: float, min_temperature: float|null, max_temperature: float|null, rain_expected: bool}
     */
    public function outlook(Farm $farm, ?int $hours = null): array
    {
        $hours ??= (int) config('farmflow.weather.lookahead_hours');
        $records = $this->between($farm, now()->startOfHour(), now()->addHours($hours));

        $rain = round((float) $records->sum('rainfall'), 2);
        $probability = (float) ($records->max('rain_probability') ?? 0);

        return [
            'available' => $records->isNotEmpty(),
            'stale' => $this->isStale($farm),
            'fetched_at' => $this->lastFetchedAt($farm)?->toIso8601String(),
            'hours' => $hours,
            'rain_mm' => $rain,
            'max_probability' => $probability,
            'et0_mm' => round((float) $records->sum('et0_mm'), 2),
            'min_temperature' => $records->min('temperature'),
            'max_temperature' => $records->max('temperature'),
            'rain_expected' => $records->isNotEmpty()
                && ($rain >= (float) config('farmflow.weather.rain_skip_mm') || $probability >= (float) config('farmflow.weather.rain_skip_probability')),
        ];
    }

    /**
     * Frost, heat and heavy-rain warnings for the next 48 hours.
     *
     * @return list<array{type: string, message: string}>
     */
    public function warnings(Farm $farm): array
    {
        $records = $this->between($farm, now()->startOfHour(), now()->addHours(48));

        if ($records->isEmpty()) {
            return [];
        }

        $warnings = [];
        $min = $records->min('temperature');
        $max = $records->max('temperature');
        $heaviestDay = $records->groupBy(fn (WeatherRecord $record) => $record->recorded_at->setTimezone($farm->timezone)->toDateString())
            ->map(fn (Collection $day) => (float) $day->sum('rainfall'))
            ->max();

        if ($min !== null && $min <= (float) config('farmflow.weather.frost_celsius')) {
            $warnings[] = ['type' => 'frost', 'message' => "Frost risk: temperatures down to {$min}°C in the next 48 hours. Avoid watering in the evening."];
        }

        if ($max !== null && $max >= (float) config('farmflow.weather.heat_celsius')) {
            $warnings[] = ['type' => 'heat', 'message' => "Heat stress: up to {$max}°C in the next 48 hours. Water early in the morning and watch dry zones."];
        }

        if ($heaviestDay >= (float) config('farmflow.weather.heavy_rain_mm')) {
            $warnings[] = ['type' => 'heavy_rain', 'message' => 'Heavy rain: up to '.round($heaviestDay, 1).' mm in a day. Automatic watering will pause; check drainage.'];
        }

        return $warnings;
    }

    /**
     * The hour closest to now (latest at or before now).
     */
    public function current(Farm $farm): ?WeatherRecord
    {
        return $farm->weatherRecords()->where('recorded_at', '<=', now())->latest('recorded_at')->first();
    }

    /**
     * Hourly rows for charts.
     *
     * @return list<array{time: string, temperature: float|null, humidity: float|null, rain: float|null, probability: float|null, et0: float|null, code: int|null, wind: float|null}>
     */
    public function hourly(Farm $farm, int $hours = 48): array
    {
        return $this->between($farm, now()->startOfHour(), now()->addHours($hours))
            ->map(fn (WeatherRecord $record) => [
                'time' => $record->recorded_at->toIso8601String(),
                'temperature' => $record->temperature,
                'humidity' => $record->humidity,
                'rain' => $record->rainfall,
                'probability' => $record->rain_probability,
                'et0' => $record->et0_mm,
                'code' => $record->weather_code,
                'wind' => $record->wind_speed,
            ])->values()->all();
    }

    /**
     * Daily summaries in the farm's own timezone.
     *
     * @return list<array{date: string, min: float|null, max: float|null, rain: float, probability: float, et0: float, code: int|null}>
     */
    public function daily(Farm $farm, int $days = 7): array
    {
        $start = now()->setTimezone($farm->timezone)->startOfDay()->utc();

        return $this->between($farm, $start, $start->addDays($days))
            ->groupBy(fn (WeatherRecord $record) => $record->recorded_at->setTimezone($farm->timezone)->toDateString())
            ->map(fn (Collection $day, string $date) => [
                'date' => $date,
                'min' => $day->min('temperature'),
                'max' => $day->max('temperature'),
                'rain' => round((float) $day->sum('rainfall'), 1),
                'probability' => (float) ($day->max('rain_probability') ?? 0),
                'et0' => round((float) $day->sum('et0_mm'), 1),
                // The most severe WMO code of the day (higher codes are worse weather).
                'code' => $day->max('weather_code'),
            ])->values()->all();
    }

    /**
     * Stored hourly rows in a UTC window, oldest first.
     *
     * @return Collection<int, WeatherRecord>
     */
    public function between(Farm $farm, \DateTimeInterface $from, \DateTimeInterface $to): Collection
    {
        return $farm->weatherRecords()
            ->whereBetween('recorded_at', [$from, $to])
            ->orderBy('recorded_at')
            ->get();
    }
}
