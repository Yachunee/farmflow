<?php

namespace App\Models;

use Database\Factories\IrrigationRecommendationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['location_id', 'recommendation', 'reason', 'duration_seconds', 'water_liters', 'status'])]
class IrrigationRecommendation extends Model
{
    /** @use HasFactory<IrrigationRecommendationFactory> */
    use HasFactory;

    /** Soil is dry: water now (auto-applied in auto mode, pending in manual mode). */
    public const TYPE_WATER = 'water';

    /** Soil is dry but rain is forecast, so the run was held back. */
    public const TYPE_RAIN_DELAY = 'rain_delay';

    /** Soil is dry but the controller is offline, so no command could be sent. */
    public const TYPE_DEVICE_OFFLINE = 'device_offline';

    /** A scheduled run was skipped because the soil was already wet or the zone is off. */
    public const TYPE_SCHEDULE_SKIPPED = 'schedule_skipped';

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DISMISSED = 'dismissed';

    public const STATUS_AUTO_APPLIED = 'auto_applied';

    /** The condition cleared by itself (soil back in range). */
    public const STATUS_RESOLVED = 'resolved';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'water_liters' => 'float',
        ];
    }

    /**
     * Card data for dashboards and the zone page.
     *
     * @return array{id: int, type: string, reason: string, status: string, duration_minutes: int|null, water_liters: float|null, created_at: string|null, zone: array{id: int, name: string}|null}
     */
    public function present(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->recommendation,
            'reason' => $this->reason,
            'status' => $this->status,
            'duration_minutes' => $this->duration_seconds === null ? null : (int) ceil($this->duration_seconds / 60),
            'water_liters' => $this->water_liters,
            'created_at' => $this->created_at?->toIso8601String(),
            'zone' => $this->relationLoaded('location') && $this->location
                ? ['id' => $this->location->id, 'name' => $this->location->name]
                : null,
        ];
    }

    /**
     * Pending items the farm admin can act on.
     *
     * @param  Builder<IrrigationRecommendation>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING);
    }

    /**
     * @return BelongsTo<FarmLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(FarmLocation::class, 'location_id');
    }
}
