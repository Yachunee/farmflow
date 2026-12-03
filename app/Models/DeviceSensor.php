<?php

namespace App\Models;

use App\Enums\SensorType;
use Database\Factories\DeviceSensorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One ESP32 input channel wired to a monitoring location.
 */
#[Fillable(['device_id', 'location_id', 'sensor_type', 'channel_number', 'calibration_dry', 'calibration_wet', 'is_active'])]
class DeviceSensor extends Model
{
    /** @use HasFactory<DeviceSensorFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sensor_type' => SensorType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Raw capacitive ADC value to 0-100 % using this channel's calibration (dry reads higher than wet).
     * Null when the channel is not calibrated.
     */
    public function moisturePercent(int $raw): ?float
    {
        if ($this->calibration_dry === null || $this->calibration_wet === null || $this->calibration_dry === $this->calibration_wet) {
            return null;
        }

        $percent = ($this->calibration_dry - $raw) / ($this->calibration_dry - $this->calibration_wet) * 100;

        return round(max(0, min(100, $percent)), 2);
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<FarmLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(FarmLocation::class, 'location_id');
    }

    /**
     * @return HasMany<SensorReading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    /**
     * @return HasOne<SensorReading, $this>
     */
    public function latestReading(): HasOne
    {
        return $this->hasOne(SensorReading::class)->ofMany(['recorded_at' => 'max', 'id' => 'max']);
    }
}
