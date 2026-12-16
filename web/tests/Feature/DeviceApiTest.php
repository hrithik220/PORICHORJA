<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\Reading;
use App\Models\User;
use App\Services\ScreeningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

/**
 * Device API: token authentication, validation and duplicate-safe retries.
 */
class DeviceApiTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(Device $device): array
    {
        return [
            'Authorization' => 'Bearer '.$device->api_key,
            'Accept' => 'application/json',
        ];
    }

    private function readings(array $overrides = []): array
    {
        return array_merge([
            'systolic_bp' => 118,
            'diastolic_bp' => 76,
            'pulse_rate' => 70,
            'blood_glucose' => 95,
            'spo2' => 98,
            'body_temperature' => 36.8,
            'respiration_rate' => 15,
        ], $overrides);
    }

    /**
     * Fake a successful screening response from the ML service.
     */
    private function fakeScreening(string $outcome = 'normal', int $flagged = 0): void
    {
        Http::fake([
            '*/screen' => Http::response([
                'session_id' => 1,
                'outcome' => $outcome,
                'flagged_count' => $flagged,
                'results' => [],
                'engine' => 'threshold-rules',
                'engine_version' => '1.0.0',
                'screening_type' => 'rule_based_threshold',
                'is_diagnosis' => false,
            ]),
        ]);
    }

    // ---------------------------------------------------------------- auth

    public function test_request_without_token_is_rejected(): void
    {
        $response = $this->postJson('/api/v1/device/session', [
            'session_uuid' => '0192f8a1-1111-7000-8000-000000000001',
            'patient_code' => 'PT-0001',
        ]);

        $response->assertStatus(401);
    }

    public function test_request_with_wrong_token_is_rejected(): void
    {
        $response = $this->postJson('/api/v1/device/session', [
            'session_uuid' => '0192f8a1-1111-7000-8000-000000000001',
            'patient_code' => 'PT-0001',
        ], ['Authorization' => 'Bearer not-a-real-key']);

        $response->assertStatus(401);
    }

    public function test_inactive_device_is_rejected(): void
    {
        $device = $this->makeDevice();
        $device->update(['status' => 'maintenance']);

        $response = $this->postJson('/api/v1/device/session', [
            'session_uuid' => '0192f8a1-1111-7000-8000-000000000001',
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device));

        $response->assertStatus(403);
    }

    public function test_heartbeat_records_last_seen(): void
    {
        $device = $this->makeDevice();

        $response = $this->postJson('/api/v1/device/heartbeat', [
            'firmware_version' => '1.2.3',
        ], $this->authHeaders($device));

        $response->assertOk();
        $this->assertNotNull($device->fresh()->last_seen_at);
        $this->assertSame('1.2.3', $device->fresh()->firmware_version);
    }

    // ------------------------------------------------------------- session

    public function test_device_can_open_a_session_for_a_clinic_patient(): void
    {
        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $patient = $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $response = $this->postJson('/api/v1/device/session', [
            'session_uuid' => '0192f8a1-1111-7000-8000-000000000001',
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device));

        $response->assertStatus(201);
        $response->assertJsonPath('duplicate', false);
        $response->assertJsonPath('session.patient_code', 'PT-0001');

        $this->assertDatabaseHas('measurement_sessions', [
            'uuid' => '0192f8a1-1111-7000-8000-000000000001',
            'patient_id' => $patient->id,
            'device_id' => $device->id,
            'status' => 'pending',
        ]);
    }

    public function test_device_cannot_open_a_session_for_another_clinics_patient(): void
    {
        $device = $this->makeDevice($this->makeClinic('CLN-A'));
        $otherPatient = $this->makePatient($this->makeClinic('CLN-B'), ['patient_code' => 'PT-0002']);

        $response = $this->postJson('/api/v1/device/session', [
            'session_uuid' => '0192f8a1-1111-7000-8000-000000000002',
            'patient_code' => 'PT-0002',
        ], $this->authHeaders($device));

        $response->assertStatus(404);
        $this->assertDatabaseMissing('measurement_sessions', [
            'uuid' => '0192f8a1-1111-7000-8000-000000000002',
        ]);
    }

    public function test_opening_the_same_session_twice_is_idempotent(): void
    {
        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $payload = [
            'session_uuid' => '0192f8a1-1111-7000-8000-000000000003',
            'patient_code' => 'PT-0001',
        ];

        $this->postJson('/api/v1/device/session', $payload, $this->authHeaders($device))
            ->assertStatus(201);

        $second = $this->postJson('/api/v1/device/session', $payload, $this->authHeaders($device));

        $second->assertStatus(200);
        $second->assertJsonPath('duplicate', true);

        $this->assertSame(1, MeasurementSession::count());
    }

    // ------------------------------------------------------------ readings

    public function test_device_can_upload_readings(): void
    {
        $this->fakeScreening();

        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $patient = $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $uuid = '0192f8a1-1111-7000-8000-000000000010';

        $this->postJson('/api/v1/device/session', [
            'session_uuid' => $uuid,
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device))->assertStatus(201);

        $response = $this->postJson('/api/v1/device/readings', [
            'session_uuid' => $uuid,
            'readings' => $this->readings(),
        ], $this->authHeaders($device));

        $response->assertOk();
        $response->assertJsonPath('stored', 7);
        $response->assertJsonPath('duplicates', 0);
        $response->assertJsonPath('complete', true);
        $response->assertJsonPath('session.status', 'completed');

        $this->assertSame(7, Reading::count());
        $this->assertSame(
            118.0,
            (float) Reading::where('parameter', 'systolic_bp')->value('value')
        );
    }

    public function test_uploading_the_same_readings_twice_does_not_duplicate(): void
    {
        $this->fakeScreening();

        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $uuid = '0192f8a1-1111-7000-8000-000000000011';

        $this->postJson('/api/v1/device/session', [
            'session_uuid' => $uuid,
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device));

        $payload = [
            'session_uuid' => $uuid,
            'readings' => $this->readings(),
        ];

        $this->postJson('/api/v1/device/readings', $payload, $this->authHeaders($device))
            ->assertJsonPath('stored', 7);

        $second = $this->postJson('/api/v1/device/readings', $payload, $this->authHeaders($device));

        $second->assertOk();
        $second->assertJsonPath('stored', 0);
        $second->assertJsonPath('duplicates', 7);

        // Still exactly 7 readings — the retry did not create extra rows.
        $this->assertSame(7, Reading::count());
    }

    public function test_partial_upload_is_accepted_and_not_marked_complete(): void
    {
        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $uuid = '0192f8a1-1111-7000-8000-000000000012';

        $this->postJson('/api/v1/device/session', [
            'session_uuid' => $uuid,
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device));

        $response = $this->postJson('/api/v1/device/readings', [
            'session_uuid' => $uuid,
            'readings' => ['systolic_bp' => 118, 'diastolic_bp' => 76],
        ], $this->authHeaders($device));

        $response->assertOk();
        $response->assertJsonPath('complete', false);
        $response->assertJsonPath('stored', 2);
        $this->assertSame(2, Reading::count());
    }

    public function test_upload_for_unknown_session_is_rejected(): void
    {
        $device = $this->makeDevice();

        $response = $this->postJson('/api/v1/device/readings', [
            'session_uuid' => '0192f8a1-1111-7000-8000-000000000099',
            'readings' => $this->readings(),
        ], $this->authHeaders($device));

        $response->assertStatus(404);
    }

    public function test_another_device_cannot_write_to_an_existing_session(): void
    {
        $clinic = $this->makeClinic();
        $deviceA = $this->makeDevice($clinic);
        $deviceB = $this->makeDevice($clinic);
        $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $uuid = '0192f8a1-1111-7000-8000-000000000013';

        $this->postJson('/api/v1/device/session', [
            'session_uuid' => $uuid,
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($deviceA));

        $response = $this->postJson('/api/v1/device/readings', [
            'session_uuid' => $uuid,
            'readings' => $this->readings(),
        ], $this->authHeaders($deviceB));

        $response->assertStatus(403);
        $this->assertSame(0, Reading::count());
    }

    public function test_implausible_values_are_rejected(): void
    {
        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $uuid = '0192f8a1-1111-7000-8000-000000000014';

        $this->postJson('/api/v1/device/session', [
            'session_uuid' => $uuid,
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device));

        $response = $this->postJson('/api/v1/device/readings', [
            'session_uuid' => $uuid,
            'readings' => $this->readings(['pulse_rate' => 900]),
        ], $this->authHeaders($device));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('readings.pulse_rate');
        $this->assertSame(0, Reading::count());
    }

    public function test_unknown_parameter_is_rejected(): void
    {
        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $uuid = '0192f8a1-1111-7000-8000-000000000015';

        $this->postJson('/api/v1/device/session', [
            'session_uuid' => $uuid,
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device));

        $response = $this->postJson('/api/v1/device/readings', [
            'session_uuid' => $uuid,
            'readings' => $this->readings(['blood_type' => 'A+']),
        ], $this->authHeaders($device));

        $response->assertStatus(422);
    }

    public function test_missing_patient_code_is_rejected(): void
    {
        $device = $this->makeDevice();

        $response = $this->postJson('/api/v1/device/session', [
            'session_uuid' => '0192f8a1-1111-7000-8000-000000000016',
        ], $this->authHeaders($device));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('patient_code');
    }

    public function test_screening_result_is_stored_on_the_session(): void
    {
        $this->fakeScreening('high_risk', 2);

        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $uuid = '0192f8a1-1111-7000-8000-000000000017';

        $this->postJson('/api/v1/device/session', [
            'session_uuid' => $uuid,
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device));

        $this->postJson('/api/v1/device/readings', [
            'session_uuid' => $uuid,
            'readings' => $this->readings(),
        ], $this->authHeaders($device));

        $session = MeasurementSession::where('uuid', $uuid)->first();

        $this->assertSame('high_risk', $session->screening_outcome);
        $this->assertSame(2, $session->flagged_count);
        $this->assertSame('threshold-rules', $session->screening_engine);
        $this->assertFalse($session->screening_results['is_diagnosis']);
    }

    public function test_readings_are_kept_when_the_screening_service_is_down(): void
    {
        Http::fake([
            '*/screen' => Http::response([], 503),
        ]);

        $clinic = $this->makeClinic();
        $device = $this->makeDevice($clinic);
        $this->makePatient($clinic, ['patient_code' => 'PT-0001']);

        $uuid = '0192f8a1-1111-7000-8000-000000000018';

        $this->postJson('/api/v1/device/session', [
            'session_uuid' => $uuid,
            'patient_code' => 'PT-0001',
        ], $this->authHeaders($device));

        $response = $this->postJson('/api/v1/device/readings', [
            'session_uuid' => $uuid,
            'readings' => $this->readings(),
        ], $this->authHeaders($device));

        $response->assertOk();

        // The readings survive even though screening failed.
        $this->assertSame(7, Reading::count());

        $session = MeasurementSession::where('uuid', $uuid)->first();
        $this->assertSame('completed', $session->status);
        $this->assertNotNull($session->screening_error);
        $this->assertNull($session->screening_outcome);
    }
}
