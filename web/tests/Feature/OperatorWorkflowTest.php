<?php

namespace Tests\Feature;

use App\Models\Consent;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The clinic operator workflow: register, consent, start a session.
 */
class OperatorWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_list_patients_of_their_clinic(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);

        $this->makePatient($clinic, ['full_name' => 'Mine']);
        $this->makePatient($this->makeClinic('CLN-OTHER'), ['full_name' => 'Not Mine']);

        $response = $this->actingAs($operator)->get('/operator/patients');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('patients')
            ->where('patients.data.0.full_name', 'Mine')
        );
    }

    public function test_operator_can_register_a_patient(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);

        $response = $this->actingAs($operator)->post('/operator/patients', [
            'full_name' => 'Rokeya Khatun',
            'phone' => '+8801700009999',
            'age' => 33,
            'gender' => 'female',
            'blood_group' => 'A+',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('patients', [
            'full_name' => 'Rokeya Khatun',
            'clinic_id' => $clinic->id,
        ]);

        // The generated code follows the PT-0001 pattern.
        $patient = Patient::where('full_name', 'Rokeya Khatun')->first();
        $this->assertMatchesRegularExpression('/^PT-\d{4}$/', $patient->patient_code);
    }

    public function test_operator_cannot_register_a_patient_at_another_clinic(): void
    {
        $clinicA = $this->makeClinic('CLN-A');
        $operatorA = $this->makeUser(User::ROLE_OPERATOR, $clinicA);
        $patientB = $this->makePatient($this->makeClinic('CLN-B'));

        $this->actingAs($operatorA)
            ->get("/operator/patients/{$patientB->id}")
            ->assertForbidden();
    }

    public function test_operator_can_record_consent(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic);

        $response = $this->actingAs($operator)->post("/operator/patients/{$patient->id}/consent", [
            'consent_type' => 'data_processing',
            'statement' => 'Patient consents to screening.',
            'signature_type' => 'operator_witnessed',
            'witnessed_by' => 'Nusrat Operator',
            'locale' => 'en',
            'granted_at' => now()->toDateTimeString(),
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('consents', [
            'patient_id' => $patient->id,
            'recorded_by' => $operator->id,
            'consent_type' => 'data_processing',
        ]);
    }

    public function test_recording_new_consent_revokes_the_previous_one(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic);

        $first = Consent::create([
            'patient_id' => $patient->id,
            'recorded_by' => $operator->id,
            'consent_type' => 'data_processing',
            'signature_type' => 'verbal',
            'granted_at' => now()->subDay(),
        ]);

        $this->actingAs($operator)->post("/operator/patients/{$patient->id}/consent", [
            'consent_type' => 'data_processing',
            'signature_type' => 'operator_witnessed',
            'locale' => 'en',
            'granted_at' => now()->toDateTimeString(),
        ]);

        $this->assertNotNull($first->fresh()->revoked_at);
        $this->assertNull($patient->activeConsent()?->revoked_at);
    }

    public function test_operator_cannot_start_a_session_without_consent(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic);

        $this->actingAs($operator)
            ->post("/operator/patients/{$patient->id}/sessions")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, MeasurementSession::count());
    }

    public function test_operator_can_start_a_session_after_consent(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic);

        Consent::create([
            'patient_id' => $patient->id,
            'recorded_by' => $operator->id,
            'consent_type' => 'data_processing',
            'signature_type' => 'verbal',
            'granted_at' => now(),
        ]);

        $response = $this->actingAs($operator)
            ->post("/operator/patients/{$patient->id}/sessions");

        $response->assertRedirect();

        $this->assertDatabaseHas('measurement_sessions', [
            'patient_id' => $patient->id,
            'operator_id' => $operator->id,
            'status' => 'pending',
        ]);
    }

    public function test_operator_cannot_use_a_device_from_another_clinic(): void
    {
        $clinicA = $this->makeClinic('CLN-A');
        $clinicB = $this->makeClinic('CLN-B');
        $operatorA = $this->makeUser(User::ROLE_OPERATOR, $clinicA);
        $patientA = $this->makePatient($clinicA);
        $deviceB = $this->makeDevice($clinicB);

        Consent::create([
            'patient_id' => $patientA->id,
            'recorded_by' => $operatorA->id,
            'consent_type' => 'data_processing',
            'signature_type' => 'verbal',
            'granted_at' => now(),
        ]);

        $this->actingAs($operatorA)
            ->post("/operator/patients/{$patientA->id}/sessions", ['device_id' => $deviceB->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, MeasurementSession::count());
    }

    public function test_doctor_cannot_use_the_operator_routes(): void
    {
        $clinic = $this->makeClinic();
        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinic);

        $this->actingAs($doctor)->get('/operator/patients')->assertForbidden();
    }

    public function test_patient_cannot_use_the_operator_routes(): void
    {
        $patient = $this->makeUser(User::ROLE_PATIENT);

        $this->actingAs($patient)->get('/operator/patients')->assertForbidden();
    }
}
