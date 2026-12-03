<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AcknowledgeCommandRequest;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Services\WateringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceCommandController extends Controller
{
    /**
     * Hand the device its pending, unexpired commands and mark them sent.
     */
    public function index(Request $request, WateringService $watering): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        // Lock while handing out so two overlapping polls never receive the same command.
        $commands = DB::transaction(function () use ($device) {
            $commands = $device->commands()
                ->with('location')
                ->where('status', DeviceCommand::STATUS_PENDING)
                ->where('expires_at', '>', now())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            DeviceCommand::whereKey($commands->modelKeys())->update(['status' => DeviceCommand::STATUS_SENT]);

            return $commands;
        });

        return response()->json([
            'commands' => $commands->map(fn (DeviceCommand $command) => [
                'id' => $command->id,
                'type' => $command->command_type,
                'channel' => $command->location ? $watering->channelFor($command->location, $device) : null,
                'location_code' => $command->location?->code,
                'payload' => $command->payload ?? [],
                'expires_at' => $command->expires_at->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * Record the device's report on a command (acknowledged, completed or failed).
     */
    public function acknowledge(AcknowledgeCommandRequest $request, DeviceCommand $command, WateringService $watering): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        abort_unless($command->device_id === $device->id, 404);

        if ($command->status === DeviceCommand::STATUS_EXPIRED) {
            return response()->json(['message' => 'This command expired before it was carried out.', 'status' => $command->status], 409);
        }

        $watering->acknowledge($command, $request->validated('status'), $request->validated('message'));

        return response()->json(['id' => $command->id, 'status' => $command->status]);
    }
}
