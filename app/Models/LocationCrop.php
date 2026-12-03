<?php

namespace App\Models;

use Database\Factories\LocationCropFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['location_id', 'crop_id', 'planting_date', 'growth_stage', 'is_active'])]
class LocationCrop extends Model
{
    /** @use HasFactory<LocationCropFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planting_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<FarmLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(FarmLocation::class, 'location_id');
    }

    /**
     * @return BelongsTo<Crop, $this>
     */
    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }
}
