<?php

namespace App\Http\Controllers;

use App\Models\DoctorNote;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Doctor workflow: review flagged readings, browse patients and write notes.
 */
class DoctorController extends Controller
{
    /**
     * Patients registered at the doctor's clinic.
     */
    public function patients(Request $request, AuditLogger $audit): Response
    {
        $patients = Patient::query()
            ->where('clinic_id', $request->user()->clinic_id)
            ->withCount([
                'measurementSessions',
                'measurementSessions as flagged_sessions_count' => fn ($q) => $q
                    ->whereIn('screening_outcome', ['borderline', 'high_risk']),
            ])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($sub) => $sub->where('full_name', 'like', $term)
                    ->orWhere('patient_code', 'like', $term));
            })
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        $audit->log('doctor.patients.listed');

        return Inertia::render('Doctor/Patients', [
            'patients' => $patients->through(fn ($p) => [
                'id' => $p->id,
                'patient_code' => $p->patient_code,
                'full_name' => $p->full_name,
                'phone' => $p->phone,
                'age' => $p->age,
                'gender' => $p->gender,
                'blood_group' => $p->blood_group,
                'sessions_count' => $p->measurement_sessions_count,
                'flagged_sessions_count' => $p->flagged_sessions_count,
            ]),
            'filters' => [
                'q' => $request->string('q')->toString(),
            ],
        ]);
    }

    /**
     * Sessions whose screening flagged at least one reading.
     */
    public function flagged(Request $request, AuditLogger $audit): Response
    {
        $sessions = $this->scopedSessions($request)
            ->whereIn('screening_outcome', ['borderline', 'high_risk'])
            ->with(['patient:id,full_name,patient_code,age,gender', 'device:id,name'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $audit->log('doctor.flagged.listed');

        return Inertia::render('Doctor/Flagged', [
            'sessions' => $sessions->through(fn ($s) => $this->sessionSummary($s)),
            'filters' => [
                'outcome' => $request->string('outcome')->toString(),
            ],
        ]);
    }

    /**
     * All review notes written by the doctor.
     */
    public function notes(Request $request, AuditLogger $audit): Response
    {
        $notes = DoctorNote::query()
            ->where('doctor_id', $request->user()->id)
            ->with(['patient:id,full_name,patient_code', 'measurementSession:id,uuid,screening_outcome'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $audit->log('doctor.notes.listed');

        return Inertia::render('Doctor/Notes', [
            'notes' => $notes->through(fn ($n) => [
                'id' => $n->id,
                'body' => $n->body,
                'locale' => $n->locale,
                'patient_name' => $n->patient?->full_name ?? '—',
                'patient_code' => $n->patient?->patient_code ?? '—',
                'session_id' => $n->measurement_session_id,
                'outcome' => $n->measurementSession?->screening_outcome,
                'created_at' => $n->created_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * Write a review note against a measurement session.
     */
    public function storeNote(Request $request, MeasurementSession $session, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('view', $session);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'locale' => ['required', 'in:en,bn'],
        ]);

        $note = DoctorNote::create([
            'measurement_session_id' => $session->id,
            'patient_id' => $session->patient_id,
            'doctor_id' => $request->user()->id,
            'body' => $validated['body'],
            'locale' => $validated['locale'],
        ]);

        $audit->log('doctor.note.created', $note, [
            'session_id' => $session->id,
        ]);

        return back()->with('success', 'Review note saved.');
    }

    /**
     * Base query for sessions the doctor may see.
     */
    private function scopedSessions(Request $request)
    {
        return MeasurementSession::query()
            ->where('clinic_id', $request->user()->clinic_id);
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionSummary(MeasurementSession $session): array
    {
        return [
            'id' => $session->id,
            'uuid' => $session->uuid,
            'patient_name' => $session->patient?->full_name ?? '—',
            'patient_code' => $session->patient?->patient_code ?? '—',
            'patient_age' => $session->patient?->age,
            'device_name' => $session->device?->name,
            'status' => $session->status,
            'outcome' => $session->screening_outcome,
            'flagged_count' => $session->flagged_count,
            'created_at' => $session->created_at?->toIso8601String(),
            'flagged_parameters' => collect($session->screening_results['results'] ?? [])
                ->filter(fn ($r) => ($r['status'] ?? 'normal') !== 'normal')
                ->map(fn ($r) => [
                    'parameter' => $r['parameter'],
                    'label_en' => $r['label_en'] ?? $r['parameter'],
                    'label_bn' => $r['label_bn'] ?? $r['parameter'],
                    'unit' => $r['unit'] ?? '',
                    'value' => $r['value'] ?? null,
                    'normal_low' => $r['normal_low'] ?? null,
                    'normal_high' => $r['normal_high'] ?? null,
                    'status' => $r['status'] ?? 'normal',
                ])
                ->values()
                ->all(),
        ];
    }
}
