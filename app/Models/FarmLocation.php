<?php

namespace App\Models;

use App\Enums\IrrigationMode;
use Database\Factories\FarmLocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A monitoring location / irrigation zone (farmflow.md §1.1).
 */
#[Fillable(['farm_id', 'name', 'code', 'description', 'latitude', 'longitude', 'irrigation_mode'])]
class FarmLocation extends Model
{
    /** @use HasFactory<FarmLocationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'irrigation_mode' => IrrigationMode::class,
        ];
    }

    /**
     * Eager-load what summary() reads.
     *
     * @param  Builder<FarmLocation>  $query
     */
    #[Scope]
    protected function withSummary(Builder $query): void
    {
        $query->with(['activeCrop.crop', 'irrigationSetting', 'sensors.latestReading']);
    }

    /**
     * Card data: latest reading and dry/good/wet status against the zone's thresholds.
     *
     * @return array{id: int, name: string, code: string, description: string|null, irrigation_mode: string, crop: string|null, growth_stage: string|null, moisture: float|null, temperature: float|null, recorded_at: string|null, dry_threshold: float|null, wet_threshold: float|null, status: string, sensor_count: int}
     */
    public function summary(): array
    {
        $readings = $this->sensors->pluck('latestReading')->filter()->sortByDesc('recorded_at');
        $latest = $readings->first();
        // Temperature/humidity channels have no moisture value; status must come from a moisture reading.
        $moisture = $readings->first(fn (SensorReading $reading) => $reading->moisture_value !== null)?->moisture_value;
        $setting = $this->irrigationSetting;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'irrigation_mode' => $this->irrigation_mode->value,
            'crop' => $this->activeCrop?->crop?->name,
            'growth_stage' => $this->activeCrop?->growth_stage,
            'moisture' => $moisture,
            'temperature' => $latest?->temperature,
            'recorded_at' => $latest?->recorded_at?->toIso8601String(),
            'dry_threshold' => $setting?->dry_threshold,
            'wet_threshold' => $setting?->wet_threshold,
            'status' => self::moistureStatus($moisture, $setting),
            'sensor_count' => $this->sensors->count(),
        ];
    }

    /**
     * dry below the dry threshold, wet above the wet threshold, otherwise good (capstone defaults 40/60).
     */
    public static function moistureStatus(?float $moisture, ?IrrigationSetting $setting): string
    {
        return match (true) {
            $moisture === null => 'unknown',
            $moisture < ($setting->dry_threshold ?? 40) => 'dry',
            $moisture > ($setting->wet_threshold ?? 60) => 'wet',
            default => 'good',
        };
    }

    /**
     * @return BelongsTo<Farm, $this>
     */
    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /**
     * @return HasMany<DeviceSensor, $this>
     */
    public function sensors(): HasMany
    {
        return $this->hasMany(DeviceSensor::class, 'location_id');
    }

    /**
     * @return HasManyThrough<SensorReading, DeviceSensor, $this>
     */
    public function readings(): HasManyThrough
    {
        return $this->hasManyThrough(SensorReading::class, DeviceSensor::class, 'location_id', 'device_sensor_id');
    }

    /**
     * @return HasOne<IrrigationSetting, $this>
     */
    public function irrigationSetting(): HasOne
    {
        return $this->hasOne(IrrigationSetting::class, 'location_id');
    }

    /**
     * @return HasMany<LocationCrop, $this>
     */
    public function locationCrops(): HasMany
    {
        return $this->hasMany(LocationCrop::class, 'location_id');
    }

    /**
     * @return HasOne<LocationCrop, $this>
     */
    public function activeCrop(): HasOne
    {
        return $this->hasOne(LocationCrop::class, 'location_id')->ofMany(['id' => 'max'], fn (Builder $query) => $query->where('is_active', true));
    }

    /**
     * @return HasMany<WateringLog, $this>
     */
    public function wateringLogs(): HasMany
    {
        return $this->hasMany(WateringLog::class, 'location_id');
    }

    /**
     * @return HasMany<WateringSchedule, $this>
     */
    public function wateringSchedules(): HasMany
    {
        return $this->hasMany(WateringSchedule::class, 'location_id');
    }

    /**
     * @return HasMany<IrrigationRecommendation, $this>
     */
    public function recommendations(): HasMany
    {
        return $this->hasMany(IrrigationRecommendation::class, 'location_id');
    }

    /**
     * @return HasMany<DeviceCommand, $this>
     */
    public function commands(): HasMany
    {
        return $this->hasMany(DeviceCommand::class, 'location_id');
    }
}
