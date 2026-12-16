<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\Reading;
use App\Services\AuditLogger;
use App\Services\ScreeningService;
use App\Services\ScreeningUnavailableException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Device-facing API for the Sheba device.
 *
 * Endpoints
 *   GET  /api/v1/device/session   - open a measurement session
 *   POST /api/v1/device/readings  - upload a set of readings
 *   POST /api/v1/device/heartbeat - report that the device is alive
 *
 * Every endpoint is idempotent. The device supplies a `session_uuid` and the
 * server reuses the existing session when it sees the same uuid again, so a
 * retry after a timeout cannot create a duplicate measurement.
 */
class DeviceApiController extends Controller
{
    /**
     * The 7 parameters the device measures, with plausible bounds.
     *
     * These mirror ml/app/parameters.py. The server validates the values
     * independently of the screening service so that an obviously corrupt
     * upload is rejected at the edge.
     */
    private const PARAMETER_BOUNDS = [
        'systolic_bp' => [50, 300],
        'diastolic_bp' => [30, 200],
        'pulse_rate' => [30, 220],
        'blood_glucose' => [20, 600],
        'spo2' => [70, 100],
        'body_temperature' => [30, 45],
        'respiration_rate' => [5, 80],
    ];

    /**
     * Open a measurement session for a patient.
     */
    public function startSession(Request $request, AuditLogger $audit): JsonResponse
    {
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'session_uuid' => ['required', 'uuid'],
            'patient_code' => ['required', 'string', 'max:32'],
            'operator_email' => ['nullable', 'email', 'max:255'],
            'started_at' => ['nullable', 'date'],
        ]);

        // A device may only act within its own clinic.
        $patient = Patient::where('patient_code', $validated['patient_code'])
            ->where('clinic_id', $device->clinic_id)
            ->first();

        if (! $patient) {
            return response()->json([
                'message' => 'No patient with that code is registered at this clinic.',
            ], 404);
        }

        // Idempotency: reuse the session if this uuid already exists.
        $existing = MeasurementSession::where('uuid', $validated['session_uuid'])->first();

        if ($existing) {
            $audit->logDevice('device.session.reused', $device->id, $existing, [
                'patient_code' => $patient->patient_code,
            ]);

            return response()->json([
                'message' => 'Session already exists.',
                'duplicate' => true,
                'session' => $this->sessionPayload($existing),
            ], 200);
        }

        $operatorId = null;
        if (! empty($validated['operator_email'])) {
            $operatorId = \App\Models\User::where('email', $validated['operator_email'])
                ->where('clinic_id', $device->clinic_id)
                ->value('id');
        }

        $session = DB::transaction(function () use ($validated, $patient, $device, $operatorId) {
            return MeasurementSession::create([
                'uuid' => $validated['session_uuid'],
                'patient_id' => $patient->id,
                'clinic_id' => $device->clinic_id,
                'device_id' => $device->id,
                'operator_id' => $operatorId,
                'consent_id' => $patient->activeConsent()?->id,
                'status' => 'pending',
                'started_at' => $validated['started_at'] ?? now(),
            ]);
        });

        $audit->logDevice('device.session.started', $device->id, $session, [
            'patient_code' => $patient->patient_code,
        ]);

        return response()->json([
            'message' => 'Session opened.',
            'duplicate' => false,
            'session' => $this->sessionPayload($session),
        ], 201);
    }

    /**
     * Upload the readings for a session.
     */
    public function uploadReadings(Request $request, AuditLogger $audit): JsonResponse
    {
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'session_uuid' => ['required', 'uuid'],
            'readings' => ['required', 'array', 'min:1'],
            'readings.*' => ['required', 'numeric'],
            'recorded_at' => ['nullable', 'date'],
            'complete' => ['nullable', 'boolean'],
        ]);

        $session = MeasurementSession::where('uuid', $validated['session_uuid'])->first();

        if (! $session) {
            return response()->json([
                'message' => 'Unknown session. Open a session before uploading readings.',
            ], 404);
        }

        // The device that owns the session is the only one allowed to write.
        if ($session->device_id !== $device->id) {
            return response()->json([
                'message' => 'This session belongs to a different device.',
            ], 403);
        }

        // Validate every parameter against the plausible bounds.
        $errors = [];
        foreach ($validated['readings'] as $parameter => $value) {
            if (! isset(self::PARAMETER_BOUNDS[$parameter])) {
                $errors["readings.{$parameter}"] = "Unknown parameter '{$parameter}'.";
                continue;
            }

            [$min, $max] = self::PARAMETER_BOUNDS[$parameter];

            if ((float) $value < $min || (float) $value > $max) {
                $errors["readings.{$parameter}"] = "Value {$value} is outside the plausible range ({$min}-{$max}).";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $recordedAt = $validated['recorded_at'] ?? now();
        $stored = 0;
        $duplicates = 0;

        DB::transaction(function () use ($session, $validated, $recordedAt, &$stored, &$duplicates) {
            foreach ($validated['readings'] as $parameter => $value) {
                $existing = Reading::where('measurement_session_id', $session->id)
                    ->where('parameter', $parameter)
                    ->first();

                if ($existing) {
                    // Keep the first value. A retry must not overwrite data.
                    $duplicates++;
                    continue;
                }

                Reading::create([
                    'measurement_session_id' => $session->id,
                    'parameter' => $parameter,
                    'value' => $value,
                    'recorded_at' => $recordedAt,
                ]);

                $stored++;
            }
        });

        $session->refresh();

        // Once all 7 parameters are present the session can be completed and
        // sent for screening.
        $readingCount = $session->readings()->count();
        $complete = $readingCount >= count(self::PARAMETER_BOUNDS);

        $screening = null;
        $screeningError = null;

        if ($complete && ($validated['complete'] ?? true) !== false) {
            $screening = $this->screenSession($session, $audit);
            $screeningError = $session->refresh()->screening_error;
        }

        $audit->logDevice('device.readings.uploaded', $device->id, $session, [
            'stored' => $stored,
            'duplicates' => $duplicates,
            'total' => $readingCount,
        ]);

        return response()->json([
            'message' => 'Readings stored.',
            'stored' => $stored,
            'duplicates' => $duplicates,
            'reading_count' => $readingCount,
            'complete' => $complete,
            'session' => $this->sessionPayload($session),
            'screening' => $screening,
            'screening_error' => $screeningError,
        ], 200);
    }

    /**
     * Report that the device is online.
     */
    public function heartbeat(Request $request): JsonResponse
    {
        $device = $request->attributes->get('device');

        $device->forceFill([
            'last_seen_at' => now(),
            'firmware_version' => $request->input('firmware_version', $device->firmware_version),
        ])->save();

        return response()->json([
            'message' => 'Heartbeat received.',
            'server_time' => now()->toIso8601String(),
            'device' => [
                'name' => $device->name,
                'serial_number' => $device->serial_number,
                'status' => $device->status,
            ],
        ]);
    }

    /**
     * Run risk screening for a completed session.
     */
    private function screenSession(MeasurementSession $session, AuditLogger $audit): ?array
    {
        $readings = $session->readings()
            ->pluck('value', 'parameter')
            ->map(fn ($v) => (float) $v)
            ->all();

        // Only screen when every parameter is present.
        if (count($readings) < count(self::PARAMETER_BOUNDS)) {
            return null;
        }

        try {
            $result = app(ScreeningService::class)->screen($session->id, $readings);
        } catch (ScreeningUnavailableException $e) {
            // The readings are kept. The session is marked so it can be
            // re-screened later.
            $session->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
                'screening_error' => $e->getMessage(),
            ])->save();

            $audit->logDevice('device.screening.failed', $session->device_id, $session, [
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        $session->forceFill([
            'status' => 'completed',
            'completed_at' => now(),
            'screening_outcome' => $result['outcome'],
            'flagged_count' => $result['flagged_count'],
            'screening_results' => $result,
            'screening_engine' => $result['engine'],
            'screening_engine_version' => $result['engine_version'],
            'screened_at' => now(),
            'screening_error' => null,
        ])->save();

        $audit->logDevice('device.screening.completed', $session->device_id, $session, [
            'outcome' => $result['outcome'],
            'flagged_count' => $result['flagged_count'],
            'engine' => $result['engine'],
        ]);

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionPayload(MeasurementSession $session): array
    {
        return [
            'id' => $session->id,
            'uuid' => $session->uuid,
            'status' => $session->status,
            'patient_code' => $session->patient->patient_code,
            'outcome' => $session->screening_outcome,
            'flagged_count' => $session->flagged_count,
            'created_at' => $session->created_at?->toIso8601String(),
        ];
    }
}
