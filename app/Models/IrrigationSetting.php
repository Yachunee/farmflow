<?php

namespace App\Models;

use Database\Factories\IrrigationSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['location_id', 'dry_threshold', 'wet_threshold', 'max_runtime_seconds', 'weather_aware'])]
class IrrigationSetting extends Model
{
    /** @use HasFactory<IrrigationSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dry_threshold' => 'float',
            'wet_threshold' => 'float',
            'max_runtime_seconds' => 'integer',
            'weather_aware' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<FarmLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(FarmLocation::class, 'location_id');
    }
}
