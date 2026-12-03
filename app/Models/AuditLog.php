<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

/**
 * Who changed what: people's actions on watering, zones, schedules, devices, users and farms.
 * Automatic engine decisions are not audited; watering logs and recommendations record those.
 */
#[Fillable(['farm_id', 'user_id', 'action', 'subject_type', 'subject_id', 'description', 'changes', 'ip_address'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** Action groups for filtering; an action is "<group>.<verb>". */
    public const GROUPS = ['watering', 'recommendation', 'zone', 'schedule', 'device', 'sensor', 'user', 'farm'];

    /** Never copied into the log. */
    private const SECRET_OR_NOISE = ['password', 'remember_token', 'api_token_hash', 'two_factor_secret', 'two_factor_recovery_codes', 'created_at', 'updated_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Record an action by the signed-in user.
     *
     * @param  array<string, array{from: mixed, to: mixed}>  $changes
     */
    public static function record(string $action, Model $subject, string $description, ?int $farmId, array $changes = []): self
    {
        return self::create([
            'farm_id' => $farmId,
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'description' => $description,
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * What the models' last save changed, minus secrets and timestamps.
     *
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public static function changesOf(?Model ...$models): array
    {
        $changes = [];

        foreach (array_filter($models) as $model) {
            $previous = $model->getPrevious();

            foreach (Arr::except($model->getChanges(), self::SECRET_OR_NOISE) as $attribute => $value) {
                $changes[$attribute] = ['from' => $previous[$attribute] ?? null, 'to' => $value];
            }
        }

        return $changes;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Farm, $this>
     */
    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }
}
