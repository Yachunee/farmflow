<?php

namespace App\Services;

use App\Enums\DeviceStatus;
use App\Enums\IrrigationMode;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\FarmLocation;
use App\Models\User;
use App\Models\WateringLog;
use Illuminate\Support\Facades\DB;

/**
 * Valve command and watering-log lifecycle: open/close commands go to the ESP32,
 * a log opens when the device confirms the valve opened and closes when it reports done.
 */
class WateringService
{
    /** Minutes a pending command waits for the device to poll before it expires. */
    public const COMMAND_TTL_MINUTES = 5;

    /** Extra seconds past the requested duration before a silent run is closed as timed out. */
    public const TIMEOUT_GRACE_SECONDS = 300;

    /** What started a watering run (watering_logs.trigger). */
    public const TRIGGER_AUTO = 'auto';

    public const TRIGGER_SCHEDULE = 'schedule';

    public const TRIGGER_MANUAL = 'manual';

    public const TRIGGER_RECOMMENDATION = 'recommendation';

    /**
     * Estimated liters for a run of this length at the configured drip-line flow rate.
     */
    public function litersFor(int $seconds): float
    {
        return round($seconds / 60 * (float) config('farmflow.flow_rate_lpm'), 2);
    }

    /**
     * The ESP32 that drives this zone's valve: the device its sensors are wired to, else the farm's first device.
     */
    public function controllerFor(FarmLocation $location): ?Device
    {
        $usable = fn (?Device $device) => $device !== null && $device->status !== DeviceStatus::Disabled;

        return $location->sensors()->with('device')->get()->pluck('device')->first($usable)
            ?? $location->farm?->devices()->where('status', '!=', DeviceStatus::Disabled)->first();
    }

    /**
     * Valve channel on the device for this zone (the zone's first sensor channel on that device).
     */
    public function channelFor(FarmLocation $location, Device $device): ?int
    {
        return $location->sensors()->where('device_id', $device->id)->orderBy('channel_number')->value('channel_number');
    }

    /**
     * True while the zone is watering or a valve-open command is still on its way.
     */
    public function isBusy(FarmLocation $location): bool
    {
        return $this->runningLog($location) !== null
            || $location->commands()
                ->where('command_type', DeviceCommand::TYPE_VALVE_OPEN)
                ->whereIn('status', DeviceCommand::OPEN_STATUSES)
                ->where(fn ($query) => $query->where('status', DeviceCommand::STATUS_ACKNOWLEDGED)->orWhere('expires_at', '>', now()))
                ->exists();
    }

    public function runningLog(FarmLocation $location): ?WateringLog
    {
        return $location->wateringLogs()->whereNull('end_time')->latest('start_time')->first();
    }

    /**
     * Queue a valve-open command. Returns null when the zone has no controller.
     */
    public function open(FarmLocation $location, int $durationSeconds, IrrigationMode $mode, ?User $user = null, ?string $reason = null, string $trigger = self::TRIGGER_MANUAL): ?DeviceCommand
    {
        $device = $this->controllerFor($location);

        if ($device === null) {
            return null;
        }

        // Lock the zone so a double click or an overlapping engine tick cannot queue two runs.
        return DB::transaction(function () use ($location, $device, $durationSeconds, $mode, $user, $reason, $trigger) {
            FarmLocation::whereKey($location->id)->lockForUpdate()->first();

            if ($this->isBusy($location)) {
                return null;
            }

            return $this->createOpenCommand($location, $device, $durationSeconds, $mode, $user, $reason, $trigger);
        });
    }

    private function createOpenCommand(FarmLocation $location, Device $device, int $durationSeconds, IrrigationMode $mode, ?User $user, ?string $reason, string $trigger): DeviceCommand
    {
        return DeviceCommand::create([
            'device_id' => $device->id,
            'location_id' => $location->id,
            'issued_by' => $user?->id,
            'command_type' => DeviceCommand::TYPE_VALVE_OPEN,
            'payload' => array_filter([
                'duration_seconds' => $durationSeconds,
                'mode' => $mode->value,
                'trigger' => $trigger,
                'reason' => $reason,
            ], fn ($value) => $value !== null),
            'status' => DeviceCommand::STATUS_PENDING,
            'expires_at' => now()->addMinutes(self::COMMAND_TTL_MINUTES),
        ]);
    }

    /**
     * Queue a valve-close command and cancel any valve-open still waiting for the device.
     */
    public function close(FarmLocation $location, ?User $user = null, ?string $reason = null): ?DeviceCommand
    {
        $device = $this->controllerFor($location);

        if ($device === null) {
            return null;
        }

        $location->commands()
            ->where('command_type', DeviceCommand::TYPE_VALVE_OPEN)
            ->where('status', DeviceCommand::STATUS_PENDING)
            ->update(['status' => DeviceCommand::STATUS_EXPIRED]);

        return DeviceCommand::create([
            'device_id' => $device->id,
            'location_id' => $location->id,
            'issued_by' => $user?->id,
            'command_type' => DeviceCommand::TYPE_VALVE_CLOSE,
            'payload' => array_filter(['reason' => $reason]),
            'status' => DeviceCommand::STATUS_PENDING,
            'expires_at' => now()->addMinutes(self::COMMAND_TTL_MINUTES),
        ]);
    }

    /**
     * Apply a status the device reported. Repeated or late reports for a finished command are ignored.
     */
    public function acknowledge(DeviceCommand $command, string $status, ?string $message = null): void
    {
        if (in_array($command->status, [DeviceCommand::STATUS_COMPLETED, DeviceCommand::STATUS_FAILED], true)) {
            return;
        }

        DB::transaction(function () use ($command, $status, $message) {
            $location = $command->location;
            $isOpen = $command->command_type === DeviceCommand::TYPE_VALVE_OPEN;

            $command->acknowledged_at ??= now();
            $command->status = $status;

            if ($status === DeviceCommand::STATUS_FAILED) {
                $command->completed_at = now();
                $command->payload = [...($command->payload ?? []), 'error' => $message ?? 'Device reported a failure.'];
                $command->save();

                if ($isOpen && $location !== null && ($log = $this->runningLog($location))) {
                    $this->closeLog($log, WateringLog::STATUS_STOPPED);
                }

                return;
            }

            if ($status === DeviceCommand::STATUS_COMPLETED) {
                $command->completed_at = now();
            }

            $command->save();

            if ($location === null) {
                return;
            }

            if ($isOpen) {
                $log = $this->runningLog($location) ?? $this->startLog($command, $location);

                if ($status === DeviceCommand::STATUS_COMPLETED) {
                    $this->closeLog($log, WateringLog::STATUS_COMPLETED);
                }
            } elseif ($status === DeviceCommand::STATUS_COMPLETED && ($log = $this->runningLog($location))) {
                $this->closeLog($log, WateringLog::STATUS_STOPPED);
            }
        });
    }

    /**
     * Expire commands the device never fetched and close runs the device never reported finished.
     *
     * @return array{expired: int, timed_out: int}
     */
    public function housekeep(): array
    {
        $expired = DeviceCommand::whereIn('status', [DeviceCommand::STATUS_PENDING, DeviceCommand::STATUS_SENT])
            ->where('expires_at', '<=', now())
            ->update(['status' => DeviceCommand::STATUS_EXPIRED]);

        $timedOut = 0;

        WateringLog::whereNull('end_time')->with('location.irrigationSetting')->each(function (WateringLog $log) use (&$timedOut) {
            $limit = $log->location?->irrigationSetting->max_runtime_seconds ?? 600;

            if ($log->start_time->addSeconds($limit + self::TIMEOUT_GRACE_SECONDS)->isPast()) {
                $this->closeLog($log, WateringLog::STATUS_TIMED_OUT, $log->start_time->addSeconds($limit));
                $timedOut++;
            }
        });

        return ['expired' => $expired, 'timed_out' => $timedOut];
    }

    private function startLog(DeviceCommand $command, FarmLocation $location): WateringLog
    {
        return $location->wateringLogs()->create([
            'device_id' => $command->device_id,
            'triggered_by' => $command->issued_by,
            'start_time' => $command->acknowledged_at ?? now(),
            'mode' => $command->payload['mode'] ?? $location->irrigation_mode->value,
            'trigger' => $command->payload['trigger'] ?? self::TRIGGER_MANUAL,
            'status' => WateringLog::STATUS_RUNNING,
        ]);
    }

    private function closeLog(WateringLog $log, string $status, ?\DateTimeInterface $endedAt = null): void
    {
        $end = $endedAt ?? now();

        $log->update([
            'end_time' => $end,
            'status' => $status,
            'water_volume_liters' => $this->litersFor((int) abs($log->start_time->diffInSeconds($end))),
        ]);

        // However the run ended (stop, wet soil, timeout), its open command is finished; otherwise the zone looks busy forever.
        DeviceCommand::where('location_id', $log->location_id)
            ->where('command_type', DeviceCommand::TYPE_VALVE_OPEN)
            ->where('status', DeviceCommand::STATUS_ACKNOWLEDGED)
            ->update(['status' => DeviceCommand::STATUS_COMPLETED, 'completed_at' => $end]);
    }
}
