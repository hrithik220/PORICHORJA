<?php

namespace App\Http\Controllers;

use App\Models\MeasurementSession;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Polling endpoint for live updates.
 *
 * The platform uses short polling instead of WebSockets, because clinics have
 * unreliable internet and a dropped WebSocket is harder to recover from than
 * a failed poll. The client asks for the state of one session and gets back
 * only what changed.
 */
class LiveUpdateController extends Controller
{
    /**
     * Return the current state of a measurement session.
     */
    public function session(Request $request, MeasurementSession $session): JsonResponse
    {
        $this->authorize('view', $session);

        $session->load('readings');

        return response()->json([
            'id' => $session->id,
            'uuid' => $session->uuid,
            'status' => $session->status,
            'outcome' => $session->screening_outcome,
            'flagged_count' => $session->flagged_count,
            'screening_error' => $session->screening_error,
            'readings_count' => $session->readings->count(),
            'readings' => $session->readings->map(fn ($r) => [
                'parameter' => $r->parameter,
                'value' => (float) $r->value,
                'recorded_at' => $r->recorded_at?->toIso8601String(),
            ])->values(),
            'updated_at' => $session->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * Return the latest sessions visible to the current user.
     *
     * Used by the dashboard to refresh the "recent measurements" list.
     */
    public function dashboard(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();

        $query = MeasurementSession::query()
            ->with(['patient:id,full_name,patient_code'])
            ->latest('id')
            ->limit(10);

        if (! $user->isAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        if ($user->isPatient()) {
            $query->whereHas('patient', fn ($q) => $q->where('user_id', $user->id));
        }

        $sessions = $query->get()->map(fn ($s) => [
            'id' => $s->id,
            'patient_name' => $s->patient->full_name,
            'patient_code' => $s->patient->patient_code,
            'status' => $s->status,
            'outcome' => $s->screening_outcome ?? 'pending',
            'flagged_count' => $s->flagged_count,
            'created_at' => $s->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'sessions' => $sessions,
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
