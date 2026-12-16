<?php

namespace Tests;

use App\Models\Clinic;
use App\Models\Device;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create a clinic for tests.
     */
    protected function makeClinic(string $code = 'CLN-TEST-001'): Clinic
    {
        return Clinic::create([
            'name' => 'Test Clinic',
            'code' => $code,
            'district' => 'Dhaka',
            'is_active' => true,
        ]);
    }

    /**
     * Create a user with the given role.
     */
    protected function makeUser(string $role, ?Clinic $clinic = null, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst(str_replace('_', ' ', $role)),
            'email' => $role.'.'.uniqid().'@test.local',
            'password' => 'password',
            'role' => $role,
            'clinic_id' => $clinic?->id,
            'is_active' => true,
            'locale' => 'en',
        ], $overrides));
    }

    /**
     * Create a patient attached to a clinic.
     */
    protected function makePatient(?Clinic $clinic = null, array $overrides = []): Patient
    {
        return Patient::create(array_merge([
            'patient_code' => 'PT-'.uniqid(),
            'clinic_id' => ($clinic ?? $this->makeClinic())->id,
            'full_name' => 'Test Patient',
            'age' => 35,
            'gender' => 'female',
            'blood_group' => 'A+',
        ], $overrides));
    }

    /**
     * Create a device attached to a clinic.
     */
    protected function makeDevice(?Clinic $clinic = null): Device
    {
        $clinic ??= $this->makeClinic();

        return Device::create([
            'clinic_id' => $clinic->id,
            'name' => 'Test Device',
            'serial_number' => 'SHEBA-TEST-'.uniqid(),
            'api_key' => Device::generateApiKey(),
            'status' => 'active',
        ]);
    }

    /**
     * Create a completed measurement session with readings.
     */
    protected function makeSession(
        Patient $patient,
        ?Clinic $clinic = null,
        array $readings = [],
        string $outcome = 'normal',
        ?User $operator = null,
    ): MeasurementSession {
        $clinic ??= $patient->clinic;

        $session = MeasurementSession::create([
            'uuid' => MeasurementSession::generateUuid(),
            'patient_id' => $patient->id,
            'clinic_id' => $clinic->id,
            'operator_id' => $operator?->id,
            'status' => 'completed',
            'started_at' => now(),
            'completed_at' => now(),
            'screening_outcome' => $outcome,
            'flagged_count' => $outcome === 'normal' ? 0 : 1,
        ]);

        $readings = $readings ?: [
            'systolic_bp' => 118,
            'diastolic_bp' => 76,
            'pulse_rate' => 70,
            'blood_glucose' => 95,
            'spo2' => 98,
            'body_temperature' => 36.8,
            'respiration_rate' => 15,
        ];

        foreach ($readings as $parameter => $value) {
            $session->readings()->create([
                'parameter' => $parameter,
                'value' => $value,
                'recorded_at' => now(),
            ]);
        }

        return $session->fresh();
    }
}
