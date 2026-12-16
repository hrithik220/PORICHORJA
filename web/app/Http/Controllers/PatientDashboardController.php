<?php

namespace App\Http\Controllers;

use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Patient facing dashboard: latest readings, history and trend data.
 */
class PatientDashboardController extends Controller
{
    public function index(Request $request, AuditLogger $audit): Response
    {
        $user = $request->user();
        $patient = Patient::where('user_id', $user->id)->first();

        if (! $patient) {
            return Inertia::render('Patient/Dashboard', [
                'patient' => null,
                'sessions' => [],
                'latestReadings' => [],
                'trends' => [],
            ]);
        }

        $sessions = $this->sessionsQuery($patient)
            ->with(['device:id,name'])
            ->latest('id')
            ->paginate(10);

        $audit->log('patient.dashboard.viewed', $patient);

        return Inertia::render('Patient/Dashboard', [
            'patient' => [
                'id' => $patient->id,
                'patient_code' => $patient->patient_code,
                'full_name' => $patient->full_name,
                'age' => $patient->age,
                'gender' => $patient->gender,
            ],
            'sessions' => $sessions->through(fn ($s) => [
                'id' => $s->id,
                'uuid' => $s->uuid,
                'status' => $s->status,
                'outcome' => $s->screening_outcome ?? 'pending',
                'flagged_count' => $s->flagged_count,
                'device_name' => $s->device?->name,
                'completed_at' => $s->completed_at?->toIso8601String(),
                'created_at' => $s->created_at?->toIso8601String(),
            ]),
            'latestReadings' => $this->latestReadings($patient),
            'trends' => $this->trends($patient),
        ]);
    }

    /**
     * History of all sessions for the patient.
     */
    public function sessions(Request $request, AuditLogger $audit): Response
    {
        $patient = Patient::where('user_id', $request->user()->id)->first();

        if (! $patient) {
            return Inertia::render('Patient/Sessions', [
                'patient' => null,
                'sessions' => [],
            ]);
        }

        $sessions = $this->sessionsQuery($patient)
            ->with(['device:id,name'])
            ->latest('id')
            ->paginate(20);

        $audit->log('patient.sessions.listed', $patient);

        return Inertia::render('Patient/Sessions', [
            'patient' => [
                'id' => $patient->id,
                'patient_code' => $patient->patient_code,
                'full_name' => $patient->full_name,
            ],
            'sessions' => $sessions->through(fn ($s) => [
                'id' => $s->id,
                'uuid' => $s->uuid,
                'status' => $s->status,
                'outcome' => $s->screening_outcome ?? 'pending',
                'flagged_count' => $s->flagged_count,
                'device_name' => $s->device?->name,
                'completed_at' => $s->completed_at?->toIso8601String(),
                'created_at' => $s->created_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * Base query scoped to one patient.
     */
    private function sessionsQuery(Patient $patient)
    {
        return MeasurementSession::query()
            ->where('patient_id', $patient->id)
            ->with(['readings']);
    }

    /**
     * The newest reading for each parameter.
     *
     * @return array<int, array<string, mixed>>
     */
    private function latestReadings(Patient $patient): array
    {
        $rows = \App\Models\Reading::query()
            ->whereIn('measurement_session_id', $this->sessionsQuery($patient)->pluck('id'))
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get();

        $latest = [];
        foreach ($rows as $reading) {
            if (! isset($latest[$reading->parameter])) {
                $latest[$reading->parameter] = $reading;
            }
        }

        return collect($latest)
            ->map(fn ($r) => [
                'parameter' => $r->parameter,
                'value' => (float) $r->value,
                'recorded_at' => $r->recorded_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * Time series per parameter for the trend charts.
     *
     * @return array<int, array<string, mixed>>
     */
    private function trends(Patient $patient): array
    {
        $sessions = $this->sessionsQuery($patient)
            ->where('status', 'completed')
            ->orderBy('completed_at')
            ->get();

        $series = [];

        foreach ($sessions as $session) {
            foreach ($session->readings as $reading) {
                $series[$reading->parameter][] = [
                    'date' => ($session->completed_at ?? $session->created_at)?->format('Y-m-d'),
                    'value' => (float) $reading->value,
                    'session_id' => $session->id,
                    'outcome' => $session->screening_outcome,
                ];
            }
        }

        return collect($series)
            ->map(fn ($points, $parameter) => [
                'parameter' => $parameter,
                'points' => array_values($points),
            ])
            ->values()
            ->all();
    }
}
