<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * End-to-end checks over the HTTP stack with seeded demo data.
 *
 * These assert that the pages actually render the data they promise, which
 * catches problems that a controller-level test would miss.
 */
class SeededPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function seedDemoData(): void
    {
        $clinic = $this->makeClinic('CLN-DHK-001');

        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic, ['email' => 'operator@test.local']);
        $doctor = $this->makeUser(User::ROLE_DOCTOR, $clinic, ['email' => 'doctor@test.local']);
        $admin = $this->makeUser(User::ROLE_ADMIN, null, ['email' => 'admin@test.local']);

        $patient = $this->makePatient($clinic, [
            'patient_code' => 'PT-0001',
            'full_name' => 'Salma Begum',
        ]);

        $session = $this->makeSession($patient, $clinic, [
            'systolic_bp' => 152,
            'diastolic_bp' => 96,
            'pulse_rate' => 92,
            'blood_glucose' => 168,
            'spo2' => 94,
            'body_temperature' => 37.2,
            'respiration_rate' => 19,
        ], 'high_risk', $operator);

        Payment::create([
            'measurement_session_id' => $session->id,
            'patient_id' => $patient->id,
            'clinic_id' => $clinic->id,
            'amount' => 10.00,
            'currency' => 'BDT',
            'method' => 'cash',
            'status' => 'paid',
            'recorded_by' => $operator->id,
            'paid_at' => now(),
        ]);

        $this->app->instance('seeded.operator', $operator);
        $this->app->instance('seeded.doctor', $doctor);
        $this->app->instance('seeded.admin', $admin);
    }

    public function test_dashboard_renders_stats_and_recent_measurements(): void
    {
        $this->seedDemoData();
        $operator = $this->app->make('seeded.operator');

        $response = $this->actingAs($operator)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('stats.patients', 1)
            ->where('stats.measurements', 1)
            ->where('stats.flagged', 1)
            ->where('stats.revenue', 10)
            ->has('recentSessions', 1)
            ->has('latestReadings', 7)
        );
    }

    public function test_session_page_shows_all_seven_readings(): void
    {
        $this->seedDemoData();
        $operator = $this->app->make('seeded.operator');
        $session = MeasurementSession::first();

        $response = $this->actingAs($operator)->get("/sessions/{$session->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('session.outcome', 'high_risk')
            ->where('session.patient.name', 'Salma Begum')
            ->has('session.readings', 7)
        );
    }

    public function test_admin_usage_page_renders_revenue_summary(): void
    {
        $this->seedDemoData();
        $admin = $this->app->make('seeded.admin');

        $response = $this->actingAs($admin)->get('/admin/usage');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('summary.total_measurements', 1)
            ->where('summary.total_revenue', 10)
            ->where('summary.paid_sessions', 1)
            ->where('outcomes.high_risk', 1)
            ->has('byClinic', 1)
        );
    }

    public function test_admin_users_page_lists_users(): void
    {
        $this->seedDemoData();
        $admin = $this->app->make('seeded.admin');

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('users')
            ->has('clinics')
        );
    }

    public function test_admin_can_create_a_user(): void
    {
        $this->seedDemoData();
        $admin = $this->app->make('seeded.admin');

        $response = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Doctor',
            'email' => 'new.doctor@test.local',
            'password' => 'password123',
            'role' => User::ROLE_DOCTOR,
            'clinic_id' => Clinic::first()->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'new.doctor@test.local',
            'role' => User::ROLE_DOCTOR,
        ]);
    }

    public function test_admin_devices_page_lists_devices(): void
    {
        $this->seedDemoData();
        $admin = $this->app->make('seeded.admin');

        $response = $this->actingAs($admin)->get('/admin/devices');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->has('devices')->has('clinics'));
    }

    public function test_admin_can_create_a_clinic(): void
    {
        $this->seedDemoData();
        $admin = $this->app->make('seeded.admin');

        $response = $this->actingAs($admin)->post('/admin/clinics', [
            'name' => 'Second Clinic',
            'code' => 'CLN-DHK-002',
            'district' => 'Dhaka',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('clinics', ['code' => 'CLN-DHK-002']);
    }

    public function test_admin_can_create_a_device_with_api_key(): void
    {
        $this->seedDemoData();
        $admin = $this->app->make('seeded.admin');

        $response = $this->actingAs($admin)->post('/admin/devices', [
            'name' => 'Sheba Device DHA-02',
            'serial_number' => 'SHEBA-DHK-0002',
            'clinic_id' => Clinic::first()->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('device_api_key');
        $this->assertDatabaseHas('devices', ['serial_number' => 'SHEBA-DHK-0002']);
    }
}
