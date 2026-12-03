<?php

namespace App\Models;

use Database\Factories\WeatherRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['farm_id', 'location_id', 'temperature', 'humidity', 'rainfall', 'rain_probability', 'et0_mm', 'weather_code', 'wind_speed', 'is_forecast', 'recorded_at'])]
class WeatherRecord extends Model
{
    /** @use HasFactory<WeatherRecordFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'humidity' => 'float',
            'rainfall' => 'float',
            'rain_probability' => 'float',
            'et0_mm' => 'float',
            'weather_code' => 'integer',
            'wind_speed' => 'float',
            'is_forecast' => 'boolean',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Farm, $this>
     */
    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /**
     * @return BelongsTo<FarmLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(FarmLocation::class, 'location_id');
    }
}
