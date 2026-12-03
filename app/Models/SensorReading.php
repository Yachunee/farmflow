<?php

namespace App\Models;

use Database\Factories\SensorReadingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historical reading; append-only, so there is no updated_at.
 */
#[Fillable(['device_sensor_id', 'moisture_value', 'temperature', 'humidity', 'recorded_at'])]
class SensorReading extends Model
{
    /** @use HasFactory<SensorReadingFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'moisture_value' => 'float',
            'temperature' => 'float',
            'humidity' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<DeviceSensor, $this>
     */
    public function sensor(): BelongsTo
    {
        return $this->belongsTo(DeviceSensor::class, 'device_sensor_id');
    }
}
