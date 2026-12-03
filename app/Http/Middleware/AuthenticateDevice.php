<?php

namespace App\Http\Middleware;

use App\Enums\DeviceStatus;
use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates an ESP32 by its bearer token (only the SHA-256 hash is stored) and records the check-in.
 */
class AuthenticateDevice
{
    /** Invalid-token requests allowed per IP per minute before the IP is cut off. */
    public const MAX_FAILED_ATTEMPTS = 20;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $failures = 'device-auth:'.$request->ip();

        if (RateLimiter::tooManyAttempts($failures, self::MAX_FAILED_ATTEMPTS)) {
            return response()->json(['message' => 'Too many invalid tokens. Try again later.'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $token = $request->bearerToken();
        $device = $token ? Device::where('api_token_hash', hash('sha256', $token))->first() : null;

        if ($device === null) {
            RateLimiter::hit($failures, 60);

            return response()->json(['message' => 'Invalid device token.'], Response::HTTP_UNAUTHORIZED);
        }

        if ($device->status === DeviceStatus::Disabled) {
            return response()->json(['message' => 'This device is disabled.'], Response::HTTP_FORBIDDEN);
        }

        $firmware = $request->header('X-Firmware-Version');

        // Record the check-in at most every 30 s; saveQuietly writes nothing when no attribute changed.
        if ($device->last_seen_at === null || $device->last_seen_at->lessThan(now()->subSeconds(30))) {
            $device->last_seen_at = now();
        }

        $device->firmware_version = $firmware ? Str::limit($firmware, 50, '') : $device->firmware_version;
        $device->saveQuietly();

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
