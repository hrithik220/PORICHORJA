<?php

namespace App\Http\Controllers;

use App\Models\Consent;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Clinic operator workflow: register a patient, record consent and start a
 * measurement session.
 */
class OperatorPatientController extends Controller
{
    public function index(Request $request, AuditLogger $audit): Response
    {
        $patients = Patient::query()
            // activeConsent() is a method, not a relation, so it cannot be
            // eager loaded. The consent id is fetched per patient below.
            ->withCount('measurementSessions')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($sub) => $sub->where('full_name', 'like', $term)
                    ->orWhere('patient_code', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        $audit->log('operator.patients.listed');

        return Inertia::render('Operator/Patients', [
            'patients' => $patients->through(fn ($p) => [
                'id' => $p->id,
                'patient_code' => $p->patient_code,
                'full_name' => $p->full_name,
                'phone' => $p->phone,
                'age' => $p->age,
                'gender' => $p->gender,
                'blood_group' => $p->blood_group,
                'sessions_count' => $p->measurement_sessions_count,
                'consent_id' => $p->activeConsent()?->id,
                'consent_active' => $p->activeConsent() !== null,
            ]),
            'filters' => [
                'q' => $request->string('q')->toString(),
            ],
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'age' => ['nullable', 'integer', 'min:0', 'max:130'],
            'gender' => ['nullable', 'string', 'max:16'],
            'blood_group' => ['nullable', 'string', 'max:8'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $code = $this->nextPatientCode();

        $patient = Patient::create([
            ...$validated,
            'patient_code' => $code,
            'clinic_id' => $request->user()->clinic_id,
        ]);

        $audit->log('operator.patient.created', $patient, [
            'patient_code' => $patient->patient_code,
        ]);

        return back()->with('success', "Patient {$patient->patient_code} registered.");
    }

    public function show(Request $request, Patient $patient, AuditLogger $audit): Response
    {
        $this->authorize('view', $patient);

        $patient->load(['consents' => fn ($q) => $q->with('recorder:id,name')->latest('granted_at')]);

        $audit->log('operator.patient.viewed', $patient);

        return Inertia::render('Operator/PatientShow', [
            'patient' => [
                'id' => $patient->id,
                'patient_code' => $patient->patient_code,
                'full_name' => $patient->full_name,
                'phone' => $patient->phone,
                'age' => $patient->age,
                'gender' => $patient->gender,
                'blood_group' => $patient->blood_group,
                'address' => $patient->address,
            ],
            'consents' => $patient->consents->map(fn ($c) => [
                'id' => $c->id,
                'consent_type' => $c->consent_type,
                'statement' => $c->statement,
                'signature_type' => $c->signature_type,
                'witnessed_by' => $c->witnessed_by,
                'recorded_by' => $c->recorder?->name,
                'granted_at' => $c->granted_at?->toIso8601String(),
                'revoked_at' => $c->revoked_at?->toIso8601String(),
                'is_active' => $c->isActive(),
            ])->all(),
        ]);
    }

    /**
     * Record a consent decision for a patient.
     */
    public function storeConsent(Request $request, Patient $patient, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $patient);

        $validated = $request->validate([
            'consent_type' => ['required', 'string', 'max:32'],
            'statement' => ['nullable', 'string', 'max:2000'],
            'signature_type' => ['required', 'string', 'max:32'],
            'witnessed_by' => ['nullable', 'string', 'max:255'],
            'locale' => ['required', 'in:en,bn'],
            'granted_at' => ['required', 'date'],
        ]);

        // Recording a new consent revokes the previous active one so there is
        // only ever a single active consent per patient.
        DB::transaction(function () use ($patient, $validated, $request) {
            $patient->consents()
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            Consent::create([
                ...$validated,
                'patient_id' => $patient->id,
                'recorded_by' => $request->user()->id,
                'granted_at' => $validated['granted_at'],
            ]);
        });

        $audit->log('operator.consent.recorded', $patient, [
            'consent_type' => $validated['consent_type'],
        ]);

        return back()->with('success', 'Consent recorded.');
    }

    /**
     * Start a measurement session for a patient.
     *
     * The operator creates the session; the device then uploads the readings
     * against the returned uuid.
     */
    public function startSession(Request $request, Patient $patient, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $patient);

        $validated = $request->validate([
            'device_id' => ['nullable', 'exists:devices,id'],
            'consent_id' => ['nullable', 'exists:consents,id'],
        ]);

        // A consent must exist before a measurement can be taken.
        $consentId = $validated['consent_id'] ?? $patient->activeConsent()?->id;

        if (! $consentId) {
            return back()->with('error', 'Record consent before starting a measurement.');
        }

        // The device must belong to the same clinic as the patient.
        if (! empty($validated['device_id'])) {
            $device = \App\Models\Device::find($validated['device_id']);

            if (! $device || $device->clinic_id !== $patient->clinic_id) {
                return back()->with('error', 'That device does not belong to this clinic.');
            }
        }

        $session = MeasurementSession::create([
            'uuid' => MeasurementSession::generateUuid(),
            'patient_id' => $patient->id,
            'clinic_id' => $patient->clinic_id,
            'device_id' => $validated['device_id'] ?? null,
            'operator_id' => $request->user()->id,
            'consent_id' => $consentId,
            'status' => 'pending',
            'started_at' => now(),
        ]);

        $audit->log('operator.session.started', $session, [
            'patient_code' => $patient->patient_code,
        ]);

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Measurement session started. Share the session ID with the device.');
    }

    /**
     * Generate the next patient code, e.g. PT-0007.
     */
    private function nextPatientCode(): string
    {
        $clinicId = request()->user()->clinic_id;

        $last = Patient::where('clinic_id', $clinicId)
            ->where('patient_code', 'like', 'PT-%')
            ->orderByDesc('patient_code')
            ->value('patient_code');

        $next = $last ? ((int) Str::after($last, 'PT-')) + 1 : 1;

        return 'PT-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
