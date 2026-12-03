<?php

namespace App\Services;

use App\Enums\IrrigationMode;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use App\Models\SensorReading;
use App\Models\User;
use App\Models\WateringSchedule;
use Carbon\CarbonImmutable;

/**
 * Decides, per zone, whether to water now, hold for rain, recommend, or stop — and acts on it.
 *
 * Decision order: mode off → no fresh reading → already watering (stop at wet threshold) →
 * moisture in range → dry: rain forecast (weather-aware) → manual mode (recommend) → controller offline → water.
 */
class IrrigationEngine
{
    /** Soil readings older than this are too old to act on. */
    public const READING_MAX_AGE_MINUTES = 60;

    /** An identical pending recommendation is not repeated within this window. */
    public const RECOMMENDATION_COOLDOWN_HOURS = 6;

    /** Minimum and maximum minutes after a schedule's start time in which it may still fire. */
    public const SCHEDULE_WINDOW_MINUTES = 30;

    public const ACTION_NONE = 'none';

    public const ACTION_OK = 'ok';

    public const ACTION_STOP = 'stop';

    public const ACTION_WATER = 'water';

    public const ACTION_RECOMMEND = 'recommend';

    public const ACTION_RAIN_DELAY = 'rain_delay';

    public const ACTION_OFFLINE = 'offline';

    /** @var array<int, array<string, mixed>> farm id => outlook, memoised per run */
    private array $outlooks = [];

    public function __construct(private WeatherService $weather, private WateringService $watering) {}

    /**
     * One scheduler tick: housekeeping, due schedules, then every zone.
     *
     * @return array{expired: int, timed_out: int, schedules: int, decisions: array<string, int>}
     */
    public function tick(): array
    {
        $this->outlooks = [];
        $housekeeping = $this->watering->housekeep();
        $schedules = $this->runDueSchedules();

        $decisions = FarmLocation::with(['farm', 'irrigationSetting', 'sensors.latestReading'])->get()
            ->map(fn (FarmLocation $location) => $this->evaluate($location)['action'])
            ->countBy()
            ->all();

        return [...$housekeeping, 'schedules' => $schedules, 'decisions' => $decisions];
    }

    /**
     * Decide and act for one zone.
     *
     * @return array{action: string, reason: string, duration_seconds?: int}
     */
    public function evaluate(FarmLocation $location): array
    {
        $location->loadMissing(['farm', 'irrigationSetting', 'sensors.latestReading']);

        $device = $this->watering->controllerFor($location);
        $decision = $this->decide(
            $location,
            $this->outlookFor($location->farm),
            $device?->isOnline() ?? false,
            $this->watering->isBusy($location),
        );

        match ($decision['action']) {
            self::ACTION_STOP => $this->watering->close($location, null, $decision['reason']),
            self::ACTION_WATER => $this->water($location, $decision),
            self::ACTION_RECOMMEND => $this->recommendOnce($location, IrrigationRecommendation::TYPE_WATER, $decision),
            self::ACTION_RAIN_DELAY => $this->recommendOnce($location, IrrigationRecommendation::TYPE_RAIN_DELAY, $decision),
            self::ACTION_OFFLINE => $this->recommendOnce($location, IrrigationRecommendation::TYPE_DEVICE_OFFLINE, $decision),
            self::ACTION_OK => $this->resolvePending($location),
            default => null,
        };

        return $decision;
    }

    /**
     * Pure decision for one zone given the outlook, controller state and whether it is already watering.
     *
     * @param  array{available: bool, rain_expected: bool, rain_mm: float, max_probability: float, et0_mm: float, hours: int}  $outlook
     * @return array{action: string, reason: string, duration_seconds?: int}
     */
    public function decide(FarmLocation $location, array $outlook, bool $controllerOnline, bool $busy): array
    {
        $setting = $location->irrigationSetting;
        $dry = $setting->dry_threshold ?? 40.0;
        $wet = $setting->wet_threshold ?? 60.0;
        $reading = $this->latestMoistureReading($location);

        if ($location->irrigation_mode === IrrigationMode::Off) {
            return $busy
                ? ['action' => self::ACTION_STOP, 'reason' => 'Zone irrigation was switched off.']
                : ['action' => self::ACTION_NONE, 'reason' => 'Zone irrigation is off.'];
        }

        if ($reading === null || $reading->recorded_at->lessThan(now()->subMinutes(self::READING_MAX_AGE_MINUTES))) {
            return ['action' => self::ACTION_NONE, 'reason' => 'No soil reading in the last '.self::READING_MAX_AGE_MINUTES.' minutes.'];
        }

        $moisture = $reading->moisture_value;

        if ($busy) {
            return $moisture >= $wet
                ? ['action' => self::ACTION_STOP, 'reason' => "Soil reached {$moisture}% (wet threshold {$wet}%)."]
                : ['action' => self::ACTION_NONE, 'reason' => 'Watering in progress.'];
        }

        if ($moisture >= $dry) {
            return ['action' => self::ACTION_OK, 'reason' => "Soil at {$moisture}% is within range."];
        }

        $duration = $this->duration($location, $moisture, $outlook);
        $dryReason = "Soil at {$moisture}% is below the dry threshold of {$dry}%.";

        if (($setting->weather_aware ?? true) && $outlook['rain_expected']) {
            return [
                'action' => self::ACTION_RAIN_DELAY,
                'reason' => "{$dryReason} Holding off: {$outlook['rain_mm']} mm of rain (up to ".round($outlook['max_probability'])."% chance) is forecast in the next {$outlook['hours']} hours.",
                'duration_seconds' => $duration,
            ];
        }

        if ($location->irrigation_mode === IrrigationMode::Manual) {
            return ['action' => self::ACTION_RECOMMEND, 'reason' => "{$dryReason} Water for about ".$this->minutes($duration).'.', 'duration_seconds' => $duration];
        }

        if (! $controllerOnline) {
            return ['action' => self::ACTION_OFFLINE, 'reason' => "{$dryReason} The ESP32 controller is offline, so no valve command was sent.", 'duration_seconds' => $duration];
        }

        return ['action' => self::ACTION_WATER, 'reason' => "{$dryReason} Watering for ".$this->minutes($duration).'.', 'duration_seconds' => $duration];
    }

    /**
     * Run length: half the max runtime at the dry threshold, up to the full runtime for very dry soil,
     * stretched by up to 50% when the forecast evapotranspiration is high. Never below a minute.
     *
     * @param  array{et0_mm: float}  $outlook
     */
    public function duration(FarmLocation $location, float $moisture, array $outlook): int
    {
        $setting = $location->irrigationSetting;
        $max = $setting->max_runtime_seconds ?? 600;
        $dry = $setting->dry_threshold ?? 40.0;
        $wet = $setting->wet_threshold ?? 60.0;

        $deficitShare = min(1.0, max(0.3, ($wet - $moisture) / max(1.0, $wet - $dry) / 2));
        $evaporation = 1 + min(0.5, max(0.0, $outlook['et0_mm'] / 4));

        return (int) max(60, min($max, round($max * $deficitShare * $evaporation)));
    }

    /**
     * Fire every enabled schedule whose start time has arrived today in the farm's timezone.
     */
    public function runDueSchedules(): int
    {
        return WateringSchedule::where('enabled', true)
            ->with(['location.farm', 'location.irrigationSetting', 'location.sensors.latestReading'])
            ->get()
            ->filter(fn (WateringSchedule $schedule) => $this->isDue($schedule))
            ->each(fn (WateringSchedule $schedule) => $this->runSchedule($schedule))
            ->count();
    }

    public function isDue(WateringSchedule $schedule): bool
    {
        $timezone = $schedule->location->farm->timezone;
        $local = now()->setTimezone($timezone);
        $start = CarbonImmutable::parse($local->toDateString().' '.$schedule->start_time, $timezone);

        return in_array($local->dayOfWeekIso, array_map('intval', $schedule->days_of_week ?? []), true)
            && $local->betweenIncluded($start, $start->addMinutes(self::SCHEDULE_WINDOW_MINUTES))
            && ($schedule->last_run_at === null || $schedule->last_run_at->setTimezone($timezone)->toDateString() !== $local->toDateString());
    }

    /**
     * A scheduled run still checks the zone: off, already wet, rain on the way, busy or offline all skip it.
     */
    public function runSchedule(WateringSchedule $schedule): void
    {
        $schedule->update(['last_run_at' => now()]);

        $location = $schedule->location;
        $setting = $location->irrigationSetting;
        $moisture = $this->latestMoistureReading($location)?->moisture_value;
        $outlook = $this->outlookFor($location->farm);
        $at = substr($schedule->start_time, 0, 5);
        $decision = ['duration_seconds' => $schedule->duration_seconds];

        if ($location->irrigation_mode === IrrigationMode::Off) {
            $this->recommendOnce($location, IrrigationRecommendation::TYPE_SCHEDULE_SKIPPED, [...$decision, 'reason' => "Scheduled run at {$at} skipped: zone irrigation is off."], IrrigationRecommendation::STATUS_RESOLVED);

            return;
        }

        if ($moisture !== null && $moisture >= ($setting->wet_threshold ?? 60.0)) {
            $this->recommendOnce($location, IrrigationRecommendation::TYPE_SCHEDULE_SKIPPED, [...$decision, 'reason' => "Scheduled run at {$at} skipped: soil is already at {$moisture}%."], IrrigationRecommendation::STATUS_RESOLVED);

            return;
        }

        if (($setting->weather_aware ?? true) && $outlook['rain_expected']) {
            $this->recommendOnce($location, IrrigationRecommendation::TYPE_RAIN_DELAY, [...$decision, 'reason' => "Scheduled run at {$at} skipped: {$outlook['rain_mm']} mm of rain is forecast in the next {$outlook['hours']} hours."]);

            return;
        }

        if ($this->watering->isBusy($location)) {
            return;
        }

        if (! ($this->watering->controllerFor($location)?->isOnline() ?? false)) {
            $this->recommendOnce($location, IrrigationRecommendation::TYPE_DEVICE_OFFLINE, [...$decision, 'reason' => "Scheduled run at {$at} could not start: the ESP32 controller is offline."]);

            return;
        }

        $this->watering->open(
            $location,
            $schedule->duration_seconds,
            $location->irrigation_mode,
            null,
            "Scheduled run at {$at}.",
            WateringService::TRIGGER_SCHEDULE,
        );
    }

    /**
     * Accept a pending recommendation: start the suggested run now.
     */
    public function accept(IrrigationRecommendation $recommendation, User $user): bool
    {
        $location = $recommendation->location;
        $duration = $recommendation->duration_seconds ?? $location->irrigationSetting->max_runtime_seconds ?? 600;

        if ($this->watering->isBusy($location)) {
            return false;
        }

        $command = $this->watering->open($location, $duration, IrrigationMode::Manual, $user, 'Accepted recommendation.', WateringService::TRIGGER_RECOMMENDATION);

        if ($command === null) {
            return false;
        }

        $recommendation->update(['status' => IrrigationRecommendation::STATUS_ACCEPTED]);

        return true;
    }

    /**
     * @return array{available: bool, stale: bool, fetched_at: string|null, hours: int, rain_mm: float, max_probability: float, et0_mm: float, min_temperature: float|null, max_temperature: float|null, rain_expected: bool}
     */
    public function outlookFor(Farm $farm): array
    {
        return $this->outlooks[$farm->id] ??= $this->weather->outlook($farm);
    }

    public function latestMoistureReading(FarmLocation $location): ?SensorReading
    {
        return $location->sensors
            ->pluck('latestReading')
            ->filter(fn (?SensorReading $reading) => $reading?->moisture_value !== null)
            ->sortByDesc('recorded_at')
            ->first();
    }

    /**
     * @param  array{reason: string, duration_seconds?: int}  $decision
     */
    private function water(FarmLocation $location, array $decision): void
    {
        $command = $this->watering->open($location, $decision['duration_seconds'], IrrigationMode::Auto, null, $decision['reason'], WateringService::TRIGGER_AUTO);

        if ($command !== null) {
            $this->resolvePending($location);
            $this->record($location, IrrigationRecommendation::TYPE_WATER, $decision, IrrigationRecommendation::STATUS_AUTO_APPLIED);
        }
    }

    /**
     * Record a recommendation unless the same one is already pending (or was just recorded) for this zone.
     *
     * @param  array{reason: string, duration_seconds?: int}  $decision
     */
    private function recommendOnce(FarmLocation $location, string $type, array $decision, string $status = IrrigationRecommendation::STATUS_PENDING): void
    {
        $recent = $location->recommendations()
            ->where('recommendation', $type)
            ->where('created_at', '>=', now()->subHours(self::RECOMMENDATION_COOLDOWN_HOURS))
            ->whereIn('status', [IrrigationRecommendation::STATUS_PENDING, $status])
            ->exists();

        if (! $recent) {
            $this->record($location, $type, $decision, $status);
        }
    }

    /**
     * @param  array{reason: string, duration_seconds?: int}  $decision
     */
    private function record(FarmLocation $location, string $type, array $decision, string $status): IrrigationRecommendation
    {
        $duration = $decision['duration_seconds'] ?? null;

        return $location->recommendations()->create([
            'recommendation' => $type,
            'reason' => $decision['reason'],
            'duration_seconds' => $duration,
            'water_liters' => $duration ? $this->watering->litersFor($duration) : null,
            'status' => $status,
        ]);
    }

    /**
     * The soil is fine again: pending water / rain-delay / offline notices no longer need action.
     */
    private function resolvePending(FarmLocation $location): void
    {
        $location->recommendations()->pending()->update(['status' => IrrigationRecommendation::STATUS_RESOLVED]);
    }

    private function minutes(int $seconds): string
    {
        $minutes = (int) round($seconds / 60);

        return $minutes === 1 ? '1 minute' : "{$minutes} minutes";
    }
}
