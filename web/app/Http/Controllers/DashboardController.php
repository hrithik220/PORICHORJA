<?php

namespace App\Http\Controllers;

use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\Payment;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The role-aware landing page.
 *
 * Each role sees a different summary, but all queries are scoped so that a
 * user can only ever see data they are authorised to see.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, AuditLogger $audit): Response
    {
        $user = $request->user();

        $payload = [
            'stats' => $this->statsFor($user),
            'recentSessions' => $this->recentSessionsFor($user),
            'latestReadings' => $this->latestReadingsFor($user),
        ];

        $audit->log('dashboard.viewed', null, ['role' => $user->role]);

        return Inertia::render('Dashboard', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function statsFor($user): array
    {
        $sessionQuery = MeasurementSession::query();
        $patientQuery = Patient::query();
        $paymentQuery = Payment::query()->where('status', 'paid');

        if (! $user->isAdmin()) {
            $sessionQuery->where('clinic_id', $user->clinic_id);
            $patientQuery->where('clinic_id', $user->clinic_id);
            $paymentQuery->where('clinic_id', $user->clinic_id);
        }

        if ($user->isPatient()) {
            $sessionQuery->whereHas('patient', fn ($q) => $q->where('user_id', $user->id));
            $patientQuery->where('user_id', $user->id);
            $paymentQuery->whereHas('patient', fn ($q) => $q->where('user_id', $user->id));
        }

        $totalSessions = (clone $sessionQuery)->count();
        $flagged = (clone $sessionQuery)
            ->whereIn('screening_outcome', ['borderline', 'high_risk'])
            ->count();

        $revenue = (float) (clone $paymentQuery)->sum('amount');

        return [
            'patients' => (clone $patientQuery)->count(),
            'measurements' => $totalSessions,
            'flagged' => $flagged,
            'revenue' => $revenue,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentSessionsFor($user): array
    {
        $query = MeasurementSession::query()
            ->with(['patient:id,full_name,patient_code', 'device:id,name'])
            ->latest('id');

        if (! $user->isAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        if ($user->isPatient()) {
            $query->whereHas('patient', fn ($q) => $q->where('user_id', $user->id));
        }

        return $query->limit(8)->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'uuid' => $s->uuid,
                'patient_name' => $s->patient->full_name,
                'patient_code' => $s->patient->patient_code,
                'device_name' => $s->device?->name,
                'status' => $s->status,
                'outcome' => $s->screening_outcome ?? 'pending',
                'flagged_count' => $s->flagged_count,
                'created_at' => $s->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * The most recent reading for each of the 7 parameters.
     *
     * @return array<int, array<string, mixed>>
     */
    private function latestReadingsFor($user): array
    {
        $sessionIds = $this->visibleSessionIds($user);

        if ($sessionIds->isEmpty()) {
            return [];
        }

        $rows = \App\Models\Reading::query()
            ->whereIn('measurement_session_id', $sessionIds)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get();

        // Keep only the newest reading per parameter.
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
     * Ids of the measurement sessions the user is allowed to see.
     */
    private function visibleSessionIds($user)
    {
        $query = MeasurementSession::query();

        if (! $user->isAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        if ($user->isPatient()) {
            $query->whereHas('patient', fn ($q) => $q->where('user_id', $user->id));
        }

        return $query->pluck('id');
    }
}
