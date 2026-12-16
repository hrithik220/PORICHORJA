<?php

namespace App\Http\Controllers;

use App\Models\MeasurementSession;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Viewing a single measurement session and its readings.
 */
class MeasurementSessionController extends Controller
{
    public function show(Request $request, MeasurementSession $session, AuditLogger $audit): Response
    {
        // Authorization check on the record itself.
        $this->authorize('view', $session);

        $session->load([
            'patient:id,full_name,patient_code,age,gender,blood_group,clinic_id',
            'device:id,name,serial_number',
            'operator:id,name',
            'readings',
        ]);

        $audit->log('session.viewed', $session);

        return Inertia::render('Sessions/Show', [
            'session' => [
                'id' => $session->id,
                'uuid' => $session->uuid,
                'status' => $session->status,
                'outcome' => $session->screening_outcome ?? 'pending',
                'flagged_count' => $session->flagged_count,
                'screening_results' => $session->screening_results,
                'screening_engine' => $session->screening_engine,
                'screening_error' => $session->screening_error,
                'started_at' => $session->started_at?->toIso8601String(),
                'completed_at' => $session->completed_at?->toIso8601String(),
                'patient' => [
                    'name' => $session->patient->full_name,
                    'code' => $session->patient->patient_code,
                    'age' => $session->patient->age,
                    'gender' => $session->patient->gender,
                    'blood_group' => $session->patient->blood_group,
                ],
                'device' => $session->device ? [
                    'name' => $session->device->name,
                    'serial_number' => $session->device->serial_number,
                ] : null,
                'operator' => $session->operator?->name,
                'readings' => $session->readings
                    ->map(fn ($r) => [
                        'parameter' => $r->parameter,
                        'value' => (float) $r->value,
                        'recorded_at' => $r->recorded_at?->toIso8601String(),
                    ])
                    ->values()
                    ->all(),
            ],
        ]);
    }
}
