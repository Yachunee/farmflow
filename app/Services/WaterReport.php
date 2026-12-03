<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\IrrigationRecommendation;
use App\Models\SensorReading;
use App\Models\WateringLog;
use App\Models\WeatherRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Water use, weather-driven savings and the rain / evapotranspiration balance for a farm over a period.
 * Days are the farm's local days.
 *
 * @phpstan-type Period array{from: CarbonImmutable, to: CarbonImmutable, location_id: int|null, trigger: string|null}
 */
class WaterReport
{
    /** Skips that count as water saved: rain on the way, or soil already wet at a scheduled run. */
    public const SAVING_TYPES = [IrrigationRecommendation::TYPE_RAIN_DELAY, IrrigationRecommendation::TYPE_SCHEDULE_SKIPPED];

    /**
     * Resolve filters to a UTC range covering whole farm-local days (default: the last 30 days).
     *
     * @param  array{location_id?: int|null, from?: string|null, to?: string|null, trigger?: string|null}  $filters
     * @return Period
     */
    public function period(Farm $farm, array $filters): array
    {
        $to = filled($filters['to'] ?? null) ? CarbonImmutable::parse($filters['to'], $farm->timezone) : CarbonImmutable::now($farm->timezone);
        $from = filled($filters['from'] ?? null) ? CarbonImmutable::parse($filters['from'], $farm->timezone) : $to->subDays(29);

        return [
            'from' => $from->startOfDay()->utc(),
            'to' => $to->endOfDay()->utc(),
            'location_id' => $filters['location_id'] ?? null,
            'trigger' => $filters['trigger'] ?? null,
        ];
    }

    /**
     * Watering runs started in the period, filtered by zone and trigger.
     *
     * @param  Period  $period
     * @return Builder<WateringLog>
     */
    public function logs(Farm $farm, array $period): Builder
    {
        return WateringLog::query()
            ->whereIn('location_id', $farm->locations()->select('id'))
            ->when($period['location_id'], fn (Builder $query, int $id) => $query->where('location_id', $id))
            ->when($period['trigger'], fn (Builder $query, string $trigger) => $query->where('trigger', $trigger))
            ->whereBetween('start_time', [$period['from'], $period['to']]);
    }

    /**
     * Totals, per-zone figures and day / week series.
     *
     * @param  Period  $period
     * @return array{
     *     totals: array{runs: int, liters: float, minutes: float, saved_rain: float, saved_soil: float, saved: float, rain_mm: float, et0_mm: float, balance_mm: float},
     *     triggers: list<array{trigger: string, runs: int, liters: float}>,
     *     zones: list<array{id: int, name: string, runs: int, liters: float, saved: float, moisture: float|null}>,
     *     daily: list<array{date: string, liters: float, saved: float, rain_mm: float, et0_mm: float, moisture: float|null}>,
     *     weekly: list<array{week: string, liters: float, saved: float, rain_mm: float, et0_mm: float, balance_mm: float}>
     * }
     */
    public function summary(Farm $farm, array $period): array
    {
        $day = fn (CarbonInterface $time): string => $time->setTimezone($farm->timezone)->toDateString();

        $logs = $this->logs($farm, $period)->get(['location_id', 'start_time', 'end_time', 'trigger', 'water_volume_liters']);
        $savings = $this->savings($farm, $period);
        $weather = WeatherRecord::query()
            ->where('farm_id', $farm->id)
            ->whereBetween('recorded_at', [$period['from'], $period['to']->min(now())])
            ->get(['recorded_at', 'rainfall', 'et0_mm']);
        $moisture = $this->dailyMoisture($farm, $period, $day);

        $savedRain = (float) $savings->where('recommendation', IrrigationRecommendation::TYPE_RAIN_DELAY)->sum('water_liters');
        $savedSoil = (float) $savings->where('recommendation', IrrigationRecommendation::TYPE_SCHEDULE_SKIPPED)->sum('water_liters');
        $rain = (float) $weather->sum('rainfall');
        $et0 = (float) $weather->sum('et0_mm');

        $logsByDay = $logs->groupBy(fn (WateringLog $log) => $day($log->start_time));
        $savingsByDay = $savings->groupBy(fn (IrrigationRecommendation $saving) => $day($saving->created_at));
        $weatherByDay = $weather->groupBy(fn (WeatherRecord $record) => $day($record->recorded_at));

        $daily = collect(CarbonPeriod::create($period['from']->setTimezone($farm->timezone)->startOfDay(), $period['to']->setTimezone($farm->timezone)->startOfDay()))
            ->map(fn (CarbonInterface $date) => $date->toDateString())
            ->map(fn (string $date) => [
                'date' => $date,
                'liters' => round((float) $logsByDay->get($date)?->sum('water_volume_liters'), 1),
                'saved' => round((float) $savingsByDay->get($date)?->sum('water_liters'), 1),
                'rain_mm' => round((float) $weatherByDay->get($date)?->sum('rainfall'), 1),
                'et0_mm' => round((float) $weatherByDay->get($date)?->sum('et0_mm'), 1),
                'moisture' => $moisture[$date] ?? null,
            ]);

        $weekly = $daily
            ->groupBy(fn (array $row) => CarbonImmutable::parse($row['date'])->startOfWeek()->toDateString())
            ->map(fn ($rows, string $week) => [
                'week' => $week,
                'liters' => round($rows->sum('liters'), 1),
                'saved' => round($rows->sum('saved'), 1),
                'rain_mm' => round($rows->sum('rain_mm'), 1),
                'et0_mm' => round($rows->sum('et0_mm'), 1),
                'balance_mm' => round($rows->sum('rain_mm') - $rows->sum('et0_mm'), 1),
            ]);

        $zoneMoisture = $this->zoneMoisture($farm, $period);

        return [
            'totals' => [
                'runs' => $logs->count(),
                'liters' => round((float) $logs->sum('water_volume_liters'), 1),
                'minutes' => round($logs->filter(fn (WateringLog $log) => $log->end_time !== null)
                    ->sum(fn (WateringLog $log) => $log->start_time->diffInSeconds($log->end_time)) / 60, 1),
                'saved_rain' => round($savedRain, 1),
                'saved_soil' => round($savedSoil, 1),
                'saved' => round($savedRain + $savedSoil, 1),
                'rain_mm' => round($rain, 1),
                'et0_mm' => round($et0, 1),
                'balance_mm' => round($rain - $et0, 1),
            ],
            'triggers' => $logs->groupBy('trigger')
                ->map(fn ($runs, string $trigger) => [
                    'trigger' => $trigger,
                    'runs' => $runs->count(),
                    'liters' => round((float) $runs->sum('water_volume_liters'), 1),
                ])
                ->values()->all(),
            'zones' => $farm->locations()
                ->when($period['location_id'], fn (Builder $query, int $id) => $query->whereKey($id))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($zone) => [
                    'id' => $zone->id,
                    'name' => $zone->name,
                    'runs' => $logs->where('location_id', $zone->id)->count(),
                    'liters' => round((float) $logs->where('location_id', $zone->id)->sum('water_volume_liters'), 1),
                    'saved' => round((float) $savings->where('location_id', $zone->id)->sum('water_liters'), 1),
                    'moisture' => $zoneMoisture[$zone->id] ?? null,
                ])
                ->all(),
            'daily' => $daily->values()->all(),
            'weekly' => $weekly->values()->all(),
        ];
    }

    /**
     * Skipped runs (rain or wet soil) the farmer did not override, with the water they would have used.
     *
     * @param  Period  $period
     * @return EloquentCollection<int, IrrigationRecommendation>
     */
    private function savings(Farm $farm, array $period): EloquentCollection
    {
        return IrrigationRecommendation::query()
            ->whereIn('location_id', $farm->locations()->select('id'))
            ->when($period['location_id'], fn (Builder $query, int $id) => $query->where('location_id', $id))
            ->whereIn('recommendation', self::SAVING_TYPES)
            ->where('status', '!=', IrrigationRecommendation::STATUS_ACCEPTED)
            ->whereNotNull('water_liters')
            ->whereBetween('created_at', [$period['from'], $period['to']])
            ->get(['location_id', 'recommendation', 'water_liters', 'created_at']);
    }

    /**
     * Average soil moisture per farm-local day.
     *
     * @param  Period  $period
     * @param  callable(CarbonInterface): string  $day
     * @return array<string, float>
     */
    private function dailyMoisture(Farm $farm, array $period, callable $day): array
    {
        $sums = [];

        foreach ($this->readings($farm, $period)->select(['sensor_readings.moisture_value', 'sensor_readings.recorded_at'])->toBase()->cursor() as $reading) {
            $date = $day(CarbonImmutable::parse($reading->recorded_at, 'UTC'));
            $sums[$date][] = (float) $reading->moisture_value;
        }

        return array_map(fn (array $values) => round(array_sum($values) / count($values), 1), $sums);
    }

    /**
     * Average soil moisture per zone over the period.
     *
     * @param  Period  $period
     * @return array<int, float>
     */
    private function zoneMoisture(Farm $farm, array $period): array
    {
        return $this->readings($farm, $period)
            ->toBase()
            ->groupBy('device_sensors.location_id')
            ->selectRaw('device_sensors.location_id as location_id, avg(sensor_readings.moisture_value) as moisture')
            ->pluck('moisture', 'location_id')
            ->map(fn ($moisture) => round((float) $moisture, 1))
            ->all();
    }

    /**
     * Moisture readings from the farm's zones (or the filtered zone) in the period.
     *
     * @param  Period  $period
     * @return Builder<SensorReading>
     */
    private function readings(Farm $farm, array $period): Builder
    {
        return SensorReading::query()
            ->join('device_sensors', 'device_sensors.id', '=', 'sensor_readings.device_sensor_id')
            ->whereIn('device_sensors.location_id', $farm->locations()->select('id'))
            ->when($period['location_id'], fn (Builder $query, int $id) => $query->where('device_sensors.location_id', $id))
            ->whereNotNull('sensor_readings.moisture_value')
            ->whereBetween('sensor_readings.recorded_at', [$period['from'], $period['to']]);
    }
}
