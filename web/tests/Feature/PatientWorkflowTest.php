<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Patient facing dashboard, history and report download.
 */
class PatientWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makePatientUser(Patient $patient): User
    {
        $user = $this->makeUser(User::ROLE_PATIENT, $patient->clinic);
        $patient->update(['user_id' => $user->id]);

        return $user;
    }

    public function test_patient_dashboard_shows_latest_readings_and_trends(): void
    {
        $clinic = $this->makeClinic();
        $patient = $this->makePatient($clinic);
        $user = $this->makePatientUser($patient);

        $this->makeSession($patient, $clinic);
        $this->makeSession($patient, $clinic);

        $response = $this->actingAs($user)->get('/patient');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('patient.full_name', $patient->full_name)
            ->has('latestReadings', 7)
            ->has('trends', 7)
            ->where('sessions.total', 2)
        );
    }

    public function test_patient_trends_include_one_point_per_session(): void
    {
        $clinic = $this->makeClinic();
        $patient = $this->makePatient($clinic);
        $user = $this->makePatientUser($patient);

        $this->makeSession($patient, $clinic);
        $this->makeSession($patient, $clinic);

        $response = $this->actingAs($user)->get('/patient');

        $response->assertOk();

        // The trends array is ordered by whichever parameter was read first,
        // so find the systolic series rather than assuming an index.
        $trends = $response->viewData('page')['props']['trends'];

        $systolic = collect($trends)->firstWhere('parameter', 'systolic_bp');

        $this->assertNotNull($systolic, 'The systolic_bp trend series is missing.');
        $this->assertCount(2, $systolic['points']);
    }

    public function test_patient_cannot_see_another_patients_sessions(): void
    {
        $clinic = $this->makeClinic();
        $mine = $this->makePatient($clinic);
        $user = $this->makePatientUser($mine);

        $other = $this->makePatient($clinic);
        $otherSession = $this->makeSession($other, $clinic);

        $this->actingAs($user)
            ->get("/sessions/{$otherSession->id}")
            ->assertForbidden();
    }

    public function test_patient_can_download_their_own_report(): void
    {
        $clinic = $this->makeClinic();
        $patient = $this->makePatient($clinic, ['full_name' => 'Salma Begum']);
        $user = $this->makePatientUser($patient);
        $session = $this->makeSession($patient, $clinic);

        $response = $this->actingAs($user)->get("/sessions/{$session->id}/report");

        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'attachment; filename="screening-report-'.$patient->patient_code.'-'.$session->uuid.'.html"');

        $response->assertSee('Salma Begum');
        // The report must state that it is not a diagnosis.
        $response->assertSee('not a diagnosis');
    }

    public function test_patient_cannot_download_another_patients_report(): void
    {
        $clinic = $this->makeClinic();
        $mine = $this->makePatient($clinic);
        $user = $this->makePatientUser($mine);

        $other = $this->makePatient($clinic);
        $otherSession = $this->makeSession($other, $clinic);

        $this->actingAs($user)
            ->get("/sessions/{$otherSession->id}/report")
            ->assertForbidden();
    }

    public function test_patient_without_a_record_gets_an_empty_dashboard(): void
    {
        $user = $this->makeUser(User::ROLE_PATIENT, $this->makeClinic());

        $response = $this->actingAs($user)->get('/patient');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('patient', null)
            ->has('sessions')
        );
    }

    public function test_operator_cannot_access_the_patient_area(): void
    {
        $operator = $this->makeUser(User::ROLE_OPERATOR, $this->makeClinic());

        $this->actingAs($operator)->get('/patient')->assertForbidden();
    }
}
