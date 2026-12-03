<?php

namespace App\Models;

use App\Enums\IrrigationMode;
use Database\Factories\WateringLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['location_id', 'device_id', 'triggered_by', 'start_time', 'end_time', 'mode', 'trigger', 'status', 'water_volume_liters'])]
class WateringLog extends Model
{
    /** @use HasFactory<WateringLogFactory> */
    use HasFactory;

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    /** Closed early by a valve_close command or the wet threshold. */
    public const STATUS_STOPPED = 'stopped';

    /** The device never reported completion; closed by housekeeping. */
    public const STATUS_TIMED_OUT = 'timed_out';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'mode' => IrrigationMode::class,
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
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
