<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Authorization on health records.
 *
 * Every record access must be checked. These tests cover the main
 * relationships: admin, staff within their own clinic, and a patient seeing
 * only their own data.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_cannot_view_another_patients_session(): void
    {
        $clinic = $this->makeClinic();

        $owner = $this->makePatient($clinic);
        $ownerUser = $this->makeUser(User::ROLE_PATIENT, $clinic, ['user_id' => null]);
        $owner->update(['user_id' => $ownerUser->id]);

        $other = $this->makePatient($clinic);

        $ownerSession = $this->makeSession($owner, $clinic);
        $otherSession = $this->makeSession($other, $clinic);

        $this->actingAs($ownerUser)
            ->get("/sessions/{$ownerSession->id}")
            ->assertOk();

        $this->actingAs($ownerUser)
            ->get("/sessions/{$otherSession->id}")
            ->assertForbidden();
    }

    public function test_operator_cannot_view_another_clinics_session(): void
    {
        $clinicA = $this->makeClinic('CLN-A');
        $clinicB = $this->makeClinic('CLN-B');

        $patientB = $this->makePatient($clinicB);
        $sessionB = $this->makeSession($patientB, $clinicB);

        $operatorA = $this->makeUser(User::ROLE_OPERATOR, $clinicA);

        $this->actingAs($operatorA)
            ->get("/sessions/{$sessionB->id}")
            ->assertForbidden();
    }

    public function test_doctor_can_view_own_clinics_session(): void
    {
        $clinic = $this->makeClinic();
        $patient = $this->makePatient($clinic);
        $session = $this->makeSession($patient, $clinic);

        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinic);

        $this->actingAs($doctor)
            ->get("/sessions/{$session->id}")
            ->assertOk();
    }

    public function test_admin_can_view_any_session(): void
    {
        $clinic = $this->makeClinic();
        $patient = $this->makePatient($clinic);
        $session = $this->makeSession($patient, $clinic);

        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get("/sessions/{$session->id}")
            ->assertOk();
    }

    public function test_dashboard_only_shows_own_clinic_data(): void
    {
        $clinicA = $this->makeClinic('CLN-A');
        $clinicB = $this->makeClinic('CLN-B');

        $patientA = $this->makePatient($clinicA);
        $patientB = $this->makePatient($clinicB);

        $this->makeSession($patientA, $clinicA);
        $this->makeSession($patientB, $clinicB);

        $operatorA = $this->makeUser(User::ROLE_OPERATOR, $clinicA);

        $response = $this->actingAs($operatorA)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('stats.patients', 1)
            ->where('stats.measurements', 1)
        );
    }

    public function test_patient_dashboard_only_shows_own_sessions(): void
    {
        $clinic = $this->makeClinic();

        $mine = $this->makePatient($clinic);
        $mineUser = $this->makeUser(User::ROLE_PATIENT, $clinic);
        $mine->update(['user_id' => $mineUser->id]);

        $other = $this->makePatient($clinic);

        $this->makeSession($mine, $clinic);
        $this->makeSession($other, $clinic);

        $response = $this->actingAs($mineUser)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('stats.measurements', 1)
            ->where('stats.patients', 1)
        );
    }

    public function test_role_middleware_blocks_wrong_role(): void
    {
        $user = $this->makeUser(User::ROLE_PATIENT);

        $this->actingAs($user)
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_deactivated_user_cannot_access_protected_routes(): void
    {
        $user = $this->makeUser(User::ROLE_ADMIN);
        $user->update(['is_active' => false]);

        // The account is signed out and sent back to the login screen rather
        // than shown a 403, so the response does not reveal that the account
        // exists.
        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
