<?php

namespace App\Http\Controllers;

use App\Models\MeasurementSession;
use App\Models\Payment;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Billing for measurement sessions.
 *
 * This is a MOCK payment flow. No real payment gateway is integrated, and no
 * card or wallet details are ever handled. The price of one measurement is
 * 10 BDT, matching the pay-per-use model.
 */
class PaymentController extends Controller
{
    public function index(Request $request, AuditLogger $audit): Response
    {
        $payments = Payment::query()
            ->with(['patient:id,full_name,patient_code', 'clinic:id,name', 'measurementSession:id,uuid,status'])
            ->when($request->user()->isAdmin(), function ($q) {
                // Admins see every clinic.
            }, function ($q) use ($request) {
                $q->where('clinic_id', $request->user()->clinic_id);
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $audit->log('payment.list.viewed');

        return Inertia::render('Billing/Index', [
            'payments' => $payments->through(fn ($p) => [
                'id' => $p->id,
                'patient_name' => $p->patient?->full_name ?? '—',
                'patient_code' => $p->patient?->patient_code ?? '—',
                'clinic_name' => $p->clinic?->name ?? '—',
                'session_id' => $p->measurement_session_id,
                'session_uuid' => $p->measurementSession?->uuid,
                'session_status' => $p->measurementSession?->status,
                'amount' => (float) $p->amount,
                'currency' => $p->currency,
                'method' => $p->method,
                'status' => $p->status,
                'transaction_ref' => $p->transaction_ref,
                'paid_at' => $p->paid_at?->toIso8601String(),
            ]),
            'pricePerSession' => (float) Payment::PRICE_PER_SESSION,
            'summary' => [
                'total' => (clone $payments)->total(),
                'collected' => (float) (clone $payments)->where('status', 'paid')->sum('amount'),
                'pending' => (clone $payments)->where('status', 'pending')->count(),
            ],
            'filters' => [
                'status' => $request->string('status')->toString(),
            ],
        ]);
    }

    /**
     * Record a payment for a measurement session.
     *
     * One session can only be charged once: the payments table has a unique
     * constraint on measurement_session_id.
     */
    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'measurement_session_id' => ['required', 'exists:measurement_sessions,id'],
            'method' => ['required', 'in:cash,mobile,mock_card'],
            'status' => ['required', 'in:pending,paid,failed,refunded'],
        ]);

        $session = MeasurementSession::findOrFail($validated['measurement_session_id']);

        // Authorization: the operator may only bill their own clinic.
        if (! $request->user()->isAdmin() && $session->clinic_id !== $request->user()->clinic_id) {
            abort(403, 'You do not have access to this measurement.');
        }

        if (Payment::where('measurement_session_id', $session->id)->exists()) {
            return back()->with('error', 'This measurement has already been billed.');
        }

        $payment = Payment::create([
            'measurement_session_id' => $session->id,
            'patient_id' => $session->patient_id,
            'clinic_id' => $session->clinic_id,
            'amount' => Payment::PRICE_PER_SESSION,
            'currency' => 'BDT',
            'method' => $validated['method'],
            'status' => $validated['status'],
            // Mock transaction reference. No real gateway is contacted.
            'transaction_ref' => 'MOCK-'.Str::upper(Str::random(12)),
            'recorded_by' => $request->user()->id,
            'paid_at' => $validated['status'] === 'paid' ? now() : null,
        ]);

        $audit->log('payment.recorded', $payment, [
            'amount' => (float) $payment->amount,
            'method' => $payment->method,
            'status' => $payment->status,
        ]);

        return back()->with('success', 'Payment recorded.');
    }
}
