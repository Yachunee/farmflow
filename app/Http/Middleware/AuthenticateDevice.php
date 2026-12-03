<?php

namespace App\Http\Middleware;

use App\Enums\DeviceStatus;
use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates an ESP32 by its bearer token (only the SHA-256 hash is stored) and records the check-in.
 */
class AuthenticateDevice
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $device = $token ? Device::where('api_token_hash', hash('sha256', $token))->first() : null;

        if ($device === null) {
            return response()->json(['message' => 'Invalid device token.'], Response::HTTP_UNAUTHORIZED);
        }

        if ($device->status === DeviceStatus::Disabled) {
            return response()->json(['message' => 'This device is disabled.'], Response::HTTP_FORBIDDEN);
        }

        $firmware = $request->header('X-Firmware-Version');

        $device->forceFill([
            'last_seen_at' => now(),
            'firmware_version' => $firmware ? Str::limit($firmware, 50, '') : $device->firmware_version,
        ])->saveQuietly();

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
