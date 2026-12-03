<?php

namespace App\Console\Commands;

use App\Enums\SensorType;
use App\Models\Device;
use App\Models\DeviceSensor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * A fake ESP32 for demos and end-to-end runs: polls commands, opens and closes valves,
 * and posts soil readings that dry out over time and recover while a valve is open.
 */
#[Signature('farmflow:simulate-device
    {code : Device code, e.g. ESP32-001}
    {--token= : Plain device token (shown once when the device was registered)}
    {--rotate : Issue a fresh token for this run (invalidates the old one)}
    {--url= : App base URL, defaults to APP_URL}
    {--cycles=1 : Poll/report cycles to run}
    {--interval=30 : Seconds between cycles}
    {--moisture= : Start every soil channel at this percent}')]
#[Description('Simulate an ESP32 controller against the device API')]
class SimulateDevice extends Command
{
    /** Percentage points gained per cycle while a valve is open, and lost per cycle while closed. */
    private const WETTING_RATE = 6.0;

    private const DRYING_RATE = 0.6;

    public function handle(): int
    {
        $device = Device::where('device_code', $this->argument('code'))->first();

        if ($device === null) {
            $this->error("No device with code {$this->argument('code')}.");

            return self::FAILURE;
        }

        $token = $this->option('token');

        if ($this->option('rotate')) {
            $token = $device->issueToken();
            $device->save();
            $this->warn('Issued a new token for this device; the previous token no longer works.');
        }

        if (! $token) {
            $this->error('Pass --token=<plain token> or --rotate.');

            return self::FAILURE;
        }

        $http = Http::baseUrl(rtrim($this->option('url') ?: config('app.url'), '/').'/api/v1/device')
            ->withToken($token)
            ->withHeaders(['X-Firmware-Version' => 'sim-1.0'])
            ->acceptJson()
            ->timeout(10);

        $sensors = $device->sensors()->where('is_active', true)->with('latestReading')->get();
        $moisture = $sensors->mapWithKeys(fn (DeviceSensor $sensor) => [
            $sensor->channel_number => (float) ($this->option('moisture') ?? $sensor->latestReading->moisture_value ?? 45),
        ])->all();

        /** @var array<int, array{command: int, remaining: int}> $openValves channel => running valve-open */
        $openValves = [];
        $cycles = max(1, (int) $this->option('cycles'));
        $interval = max(0, (int) $this->option('interval'));

        try {
            $this->runCycles($http, $sensors, $moisture, $openValves, $cycles, $interval);
        } catch (RequestException $exception) {
            $this->error("The device API refused the request ({$exception->response->status()}): ".($exception->response->json('message') ?? 'no message'));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Poll commands, post readings and finish valves, once per cycle.
     *
     * @param  Collection<int, DeviceSensor>  $sensors
     * @param  array<int, float>  $moisture
     * @param  array<int, array{command: int, remaining: int}>  $openValves
     */
    private function runCycles(PendingRequest $http, Collection $sensors, array $moisture, array &$openValves, int $cycles, int $interval): void
    {
        for ($cycle = 1; $cycle <= $cycles; $cycle++) {
            $this->runCommands($http, $openValves);

            foreach ($moisture as $channel => $value) {
                $delta = isset($openValves[$channel]) ? self::WETTING_RATE : -self::DRYING_RATE;
                $moisture[$channel] = max(0, min(100, $value + $delta + mt_rand(-20, 20) / 100));
            }

            $readings = $sensors->map(fn (DeviceSensor $sensor) => $this->reading($sensor, $moisture[$sensor->channel_number]))->values()->all();
            $stored = $http->post('readings', ['readings' => $readings])->throw()->json('stored');

            $this->finishValves($http, $openValves, $interval);

            $this->line(sprintf(
                'cycle %d/%d: stored %d readings | moisture %s | open valves %s',
                $cycle,
                $cycles,
                $stored,
                collect($moisture)->map(fn ($value, $channel) => "ch{$channel}=".round($value, 1).'%')->implode(' '),
                $openValves === [] ? 'none' : implode(',', array_keys($openValves)),
            ));

            if ($cycle < $cycles && $interval > 0) {
                sleep($interval);
            }
        }
    }

    /**
     * @param  array<int, array{command: int, remaining: int}>  $openValves
     *
     * @param-out array<int, array{command: int, remaining: int}>  $openValves
     */
    private function runCommands(PendingRequest $http, array &$openValves): void
    {
        foreach ($http->get('commands')->throw()->json('commands') as $command) {
            $channel = $command['channel'];

            if ($channel === null) {
                $http->post("commands/{$command['id']}/ack", ['status' => 'failed', 'message' => 'No valve channel for this zone.']);

                continue;
            }

            $http->post("commands/{$command['id']}/ack", ['status' => 'acknowledged'])->throw();

            if ($command['type'] === 'valve_open') {
                $openValves[(int) $channel] = ['command' => (int) $command['id'], 'remaining' => (int) ($command['payload']['duration_seconds'] ?? 300)];
                $this->info("valve {$channel} OPEN for {$openValves[$channel]['remaining']}s (command {$command['id']})");
            } else {
                if (isset($openValves[$channel])) {
                    $http->post("commands/{$openValves[$channel]['command']}/ack", ['status' => 'completed']);
                    unset($openValves[$channel]);
                }
                $http->post("commands/{$command['id']}/ack", ['status' => 'completed'])->throw();
                $this->info("valve {$channel} CLOSED (command {$command['id']})");
            }
        }
    }

    /**
     * Count down open valves; report completion when their run time is up.
     *
     * @param  array<int, array{command: int, remaining: int}>  $openValves
     *
     * @param-out array<int, array{command: int, remaining: int}>  $openValves
     */
    private function finishValves(PendingRequest $http, array &$openValves, int $interval): void
    {
        foreach ($openValves as $channel => $valve) {
            $openValves[$channel]['remaining'] -= max($interval, 60);

            if ($openValves[$channel]['remaining'] <= 0) {
                $http->post("commands/{$valve['command']}/ack", ['status' => 'completed'])->throw();
                unset($openValves[$channel]);
                $this->info("valve {$channel} finished its run");
            }
        }
    }

    /**
     * @return array{channel: int, raw?: int, value?: float, temperature: float, humidity: float}
     */
    private function reading(DeviceSensor $sensor, float $moisture): array
    {
        $ambient = ['temperature' => round(27 + mt_rand(-200, 200) / 100, 2), 'humidity' => round(72 + mt_rand(-500, 500) / 100, 2)];

        if ($sensor->sensor_type !== SensorType::SoilMoisture) {
            return ['channel' => $sensor->channel_number, ...$ambient];
        }

        if ($sensor->calibration_dry !== null && $sensor->calibration_wet !== null) {
            $raw = (int) round($sensor->calibration_dry - $moisture / 100 * ($sensor->calibration_dry - $sensor->calibration_wet));

            return ['channel' => $sensor->channel_number, 'raw' => $raw, ...$ambient];
        }

        return ['channel' => $sensor->channel_number, 'value' => round($moisture, 2), ...$ambient];
    }
}
