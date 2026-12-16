<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Client for the FastAPI risk screening service.
 *
 * The Laravel application never talks to the ML service directly from the
 * browser. The shared token lives only in the server environment
 * (config('services.ml.token')).
 *
 * The screening service currently applies rule-based thresholds. When a real
 * trained model is available the service contract stays the same, so this
 * client does not need to change.
 */
class ScreeningService
{
    /**
     * @return array{outcome: string, flagged_count: int, results: array<int, array<string, mixed>>, engine: string, engine_version: string, screening_type: string, is_diagnosis: bool}
     *
     * @throws ScreeningUnavailableException when the service cannot be reached or rejects the request.
     */
    public function screen(int $sessionId, array $readings): array
    {
        $baseUrl = rtrim((string) config('services.ml.url'), '/');
        $token = (string) config('services.ml.token');

        try {
            $response = Http::timeout((int) config('services.ml.timeout', 10))
                ->withToken($token)
                ->acceptJson()
                ->post("{$baseUrl}/screen", [
                    'session_id' => $sessionId,
                    'readings' => $readings,
                ]);
        } catch (ConnectionException $e) {
            throw new ScreeningUnavailableException(
                'The risk screening service is unreachable.',
                previous: $e,
            );
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new ScreeningUnavailableException(
                'The risk screening service rejected this application\'s credentials.',
            );
        }

        if (! $response->successful()) {
            throw new ScreeningUnavailableException(
                'The risk screening service returned an unexpected response.',
                previous: null,
            );
        }

        return $response->json();
    }

    /**
     * Fetch the parameter metadata (units and reference ranges).
     *
     * @return array<int, array<string, mixed>>
     */
    public function parameters(): array
    {
        $baseUrl = rtrim((string) config('services.ml.url'), '/');

        try {
            $response = Http::timeout((int) config('services.ml.timeout', 10))
                ->acceptJson()
                ->get("{$baseUrl}/parameters");
        } catch (ConnectionException $e) {
            throw new ScreeningUnavailableException(
                'The risk screening service is unreachable.',
                previous: $e,
            );
        }

        if (! $response->successful()) {
            throw new ScreeningUnavailableException(
                'The risk screening service returned an unexpected response.',
            );
        }

        return $response->json('parameters', []);
    }
}
