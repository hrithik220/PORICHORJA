<?php

namespace Tests\Feature;

use App\Models\MeasurementSession;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mock payment flow and the polling endpoints.
 */
class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_record_a_payment(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic);
        $session = $this->makeSession($patient, $clinic);

        $response = $this->actingAs($operator)->post('/billing', [
            'measurement_session_id' => $session->id,
            'method' => 'cash',
            'status' => 'paid',
        ]);

        $response->assertRedirect();

        $payment = Payment::where('measurement_session_id', $session->id)->first();

        $this->assertNotNull($payment);
        $this->assertSame(10.0, (float) $payment->amount);
        $this->assertSame('BDT', $payment->currency);
        $this->assertSame('paid', $payment->status);
        $this->assertStringStartsWith('MOCK-', $payment->transaction_ref);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_the_price_is_ten_taka_per_measurement(): void
    {
        $this->assertSame(10.00, Payment::PRICE_PER_SESSION);
    }

    public function test_a_session_cannot_be_billed_twice(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic);
        $session = $this->makeSession($patient, $clinic);

        $payload = [
            'measurement_session_id' => $session->id,
            'method' => 'cash',
            'status' => 'paid',
        ];

        $this->actingAs($operator)->post('/billing', $payload)->assertRedirect();

        $this->actingAs($operator)
            ->post('/billing', $payload)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, Payment::count());
    }

    public function test_operator_cannot_bill_another_clinics_session(): void
    {
        $clinicA = $this->makeClinic('CLN-A');
        $operatorA = $this->makeUser(User::ROLE_OPERATOR, $clinicA);

        $patientB = $this->makePatient($this->makeClinic('CLN-B'));
        $sessionB = $this->makeSession($patientB, null);

        $this->actingAs($operatorA)
            ->post('/billing', [
                'measurement_session_id' => $sessionB->id,
                'method' => 'cash',
                'status' => 'paid',
            ])
            ->assertForbidden();

        $this->assertSame(0, Payment::count());
    }

    public function test_billing_page_lists_payments_for_the_clinic(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic);
        $session = $this->makeSession($patient, $clinic);

        Payment::create([
            'measurement_session_id' => $session->id,
            'patient_id' => $patient->id,
            'clinic_id' => $clinic->id,
            'amount' => 10.0,
            'method' => 'cash',
            'status' => 'paid',
            'recorded_by' => $operator->id,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($operator)->get('/billing');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('payments.total', 1)
            ->where('summary.collected', 10)
            ->where('pricePerSession', 10)
        );
    }

    public function test_patient_cannot_record_a_payment(): void
    {
        $patient = $this->makeUser(User::ROLE_PATIENT, $this->makeClinic());

        $this->actingAs($patient)
            ->post('/billing', [
                'measurement_session_id' => 1,
                'method' => 'cash',
                'status' => 'paid',
            ])
            ->assertForbidden();
    }
}

class LiveUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_endpoint_returns_current_state(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic);
        $session = $this->makeSession($patient, $clinic);

        $response = $this->actingAs($operator)->get("/live/session/{$session->id}");

        $response->assertOk();
        $response->assertJsonPath('readings_count', 7);
        $response->assertJsonPath('status', 'completed');
        $response->assertJsonCount(7, 'readings');
    }

    public function test_session_endpoint_enforces_authorization(): void
    {
        $clinicA = $this->makeClinic('CLN-A');
        $operatorA = $this->makeUser(User::ROLE_OPERATOR, $clinicA);

        $patientB = $this->makePatient($this->makeClinic('CLN-B'));
        $sessionB = $this->makeSession($patientB, null);

        $this->actingAs($operatorA)
            ->get("/live/session/{$sessionB->id}")
            ->assertForbidden();
    }

    public function test_dashboard_endpoint_returns_recent_sessions(): void
    {
        $clinic = $this->makeClinic();
        $operator = $this->makeUser(User::ROLE_OPERATOR, $clinic);
        $patient = $this->makePatient($clinic, ['full_name' => 'Live Patient']);
        $this->makeSession($patient, $clinic);

        $response = $this->actingAs($operator)->get('/live/dashboard');

        $response->assertOk();
        $response->assertJsonPath('sessions.0.patient_name', 'Live Patient');
        $response->assertJsonStructure(['sessions', 'server_time']);
    }

    public function test_guests_cannot_poll(): void
    {
        $this->get('/live/dashboard')->assertRedirect('/login');
    }
}
