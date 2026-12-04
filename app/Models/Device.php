<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * The central ESP32 controller (farmflow.md §5.3 A).
 */
#[Fillable(['farm_id', 'device_code', 'name', 'status', 'firmware_version', 'last_seen_at'])]
#[Hidden(['api_token_hash'])]
class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory, HasUuids;

    /** A device is online when it has checked in within this many seconds. */
    public const ONLINE_WINDOW_SECONDS = 120;

    /**
     * Only the public uuid is generated; the integer id stays the primary key.
     *
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Admin URLs address devices by uuid so their sequence and count are not exposed.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeviceStatus::class,
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * Replace the API token; only the SHA-256 hash is stored, the plain token is returned once.
     */
    public function issueToken(): string
    {
        $token = Str::random(40);

        $this->forceFill(['api_token_hash' => hash('sha256', $token)]);

        return $token;
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->greaterThan(now()->subSeconds(self::ONLINE_WINDOW_SECONDS));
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
        return $this->hasMany(DeviceSensor::class)->orderBy('channel_number');
    }

    /**
     * @return HasMany<DeviceCommand, $this>
     */
    public function commands(): HasMany
    {
        return $this->hasMany(DeviceCommand::class);
    }
}
