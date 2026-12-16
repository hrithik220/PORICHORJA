<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates a device request using a per-device API token.
 *
 * The device presents its key as a bearer token:
 *   Authorization: Bearer sk_...
 *
 * The token identifies exactly one device. The device's clinic is then used
 * to scope what that device may write, so a device can never attach a
 * reading to a patient belonging to another clinic.
 */
class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

        if (! $token) {
            return response()->json([
                'message' => 'Missing device token.',
            ], 401);
        }

        $device = Device::where('api_key', $token)->first();

        if (! $device) {
            return response()->json([
                'message' => 'Invalid device token.',
            ], 401);
        }

        if (! $device->isActive()) {
            return response()->json([
                'message' => 'This device is not active.',
                'device_status' => $device->status,
            ], 403);
        }

        // Record that the device is alive so the admin UI can show it.
        $device->forceFill(['last_seen_at' => now()])->save();

        $request->attributes->set('device', $device);

        return $next($request);
    }

    /**
     * Extract the bearer token from the request.
     */
    private function extractToken(Request $request): ?string
    {
        $header = (string) $request->header('Authorization');

        if (str_starts_with($header, 'Bearer ')) {
            return trim(substr($header, 7));
        }

        // Also accept an explicit header, which some embedded HTTP clients
        // find easier to configure than the Authorization header.
        $explicit = $request->header('X-Device-Token');

        return $explicit ? trim($explicit) : null;
    }
}
