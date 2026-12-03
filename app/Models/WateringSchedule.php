<?php

namespace App\Models;

use Database\Factories\WateringScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['location_id', 'start_time', 'duration_seconds', 'days_of_week', 'enabled', 'last_run_at'])]
class WateringSchedule extends Model
{
    /** @use HasFactory<WateringScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'enabled' => 'boolean',
            'last_run_at' => 'datetime',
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
