<?php

namespace Tests\Feature;

use App\Models\DoctorNote;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Doctor workflow: patient list, flagged readings and review notes.
 */
class DoctorWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_sees_flagged_sessions_for_their_clinic(): void
    {
        $clinic = $this->makeClinic();
        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinic);

        $patient = $this->makePatient($clinic, ['full_name' => 'Flagged Patient']);
        $this->makeSession($patient, $clinic, [], 'high_risk');

        $normalPatient = $this->makePatient($clinic, ['full_name' => 'Normal Patient']);
        $this->makeSession($normalPatient, $clinic, [], 'normal');

        $response = $this->actingAs($doctor)->get('/doctor/flagged');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('sessions')
            ->where('sessions.data.0.patient_name', 'Flagged Patient')
            ->where('sessions.total', 1)
        );
    }

    public function test_doctor_does_not_see_other_clinics_flagged_sessions(): void
    {
        $clinicA = $this->makeClinic('CLN-A');
        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinicA);

        $patientB = $this->makePatient($this->makeClinic('CLN-B'));
        $this->makeSession($patientB, null, [], 'high_risk');

        $response = $this->actingAs($doctor)->get('/doctor/flagged');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->where('sessions.total', 0));
    }

    public function test_flagged_sessions_expose_the_offending_parameters(): void
    {
        $clinic = $this->makeClinic();
        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinic);
        $patient = $this->makePatient($clinic);

        $session = $this->makeSession($patient, $clinic, [], 'high_risk');
        $session->forceFill([
            'screening_results' => [
                'outcome' => 'high_risk',
                'flagged_count' => 1,
                'results' => [
                    [
                        'parameter' => 'systolic_bp',
                        'label_en' => 'Systolic blood pressure',
                        'label_bn' => 'সিস্টোলিক রক্তচাপ',
                        'unit' => 'mmHg',
                        'value' => 152,
                        'normal_low' => 90,
                        'normal_high' => 120,
                        'status' => 'high_risk',
                    ],
                    [
                        'parameter' => 'spo2',
                        'label_en' => 'Blood oxygen saturation',
                        'label_bn' => 'রক্তে অক্সিজেন',
                        'unit' => '%',
                        'value' => 98,
                        'normal_low' => 95,
                        'normal_high' => 100,
                        'status' => 'normal',
                    ],
                ],
            ],
        ])->save();

        $response = $this->actingAs($doctor)->get('/doctor/flagged');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('sessions.data.0.flagged_parameters.0.parameter', 'systolic_bp')
            ->where('sessions.data.0.flagged_parameters.0.value', 152)
            ->has('sessions.data.0.flagged_parameters', 1)
        );
    }

    public function test_doctor_can_write_a_review_note(): void
    {
        $clinic = $this->makeClinic();
        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinic);
        $patient = $this->makePatient($clinic);
        $session = $this->makeSession($patient, $clinic);

        $response = $this->actingAs($doctor)->post("/doctor/sessions/{$session->id}/notes", [
            'body' => 'Blood pressure is elevated. Advise a follow-up visit.',
            'locale' => 'en',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('doctor_notes', [
            'measurement_session_id' => $session->id,
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
        ]);
    }

    public function test_doctor_cannot_write_a_note_on_another_clinics_session(): void
    {
        $clinicA = $this->makeClinic('CLN-A');
        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinicA);

        $patientB = $this->makePatient($this->makeClinic('CLN-B'));
        $sessionB = $this->makeSession($patientB, null);

        $this->actingAs($doctor)
            ->post("/doctor/sessions/{$sessionB->id}/notes", [
                'body' => 'Should not be allowed.',
                'locale' => 'en',
            ])
            ->assertForbidden();

        $this->assertSame(0, DoctorNote::count());
    }

    public function test_doctor_notes_page_lists_only_their_own_notes(): void
    {
        $clinic = $this->makeClinic();
        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinic);
        $otherDoctor = $this->makeUser(User::ROLE_DOCTOR, $clinic);

        $patient = $this->makePatient($clinic);
        $session = $this->makeSession($patient, $clinic);

        DoctorNote::create([
            'measurement_session_id' => $session->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'body' => 'My note',
            'locale' => 'en',
        ]);

        DoctorNote::create([
            'measurement_session_id' => $session->id,
            'patient_id' => $patient->id,
            'doctor_id' => $otherDoctor->id,
            'body' => 'Someone else note',
            'locale' => 'en',
        ]);

        $response = $this->actingAs($doctor)->get('/doctor/notes');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('notes.total', 1)
            ->where('notes.data.0.body', 'My note')
        );
    }

    public function test_operator_cannot_access_doctor_routes(): void
    {
        $operator = $this->makeUser(User::ROLE_OPERATOR, $this->makeClinic());

        $this->actingAs($operator)->get('/doctor/flagged')->assertForbidden();
        $this->actingAs($operator)->get('/doctor/patients')->assertForbidden();
    }
}
