<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MeasurementSession;
use App\Models\Payment;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Usage and revenue summary for the platform administrator.
 */
class UsageController extends Controller
{
    public function __invoke(Request $request, AuditLogger $audit): Response
    {
        $payments = Payment::query();
        $sessions = MeasurementSession::query();

        if ($request->filled('clinic_id')) {
            $payments->where('clinic_id', $request->integer('clinic_id'));
            $sessions->where('clinic_id', $request->integer('clinic_id'));
        }

        $paidPayments = (clone $payments)->where('status', 'paid');

        $totalRevenue = (float) (clone $paidPayments)->sum('amount');
        $paidCount = (clone $paidPayments)->count();

        $outcomes = MeasurementSession::query()
            ->selectRaw('screening_outcome, count(*) as total')
            ->when($request->filled('clinic_id'), fn ($q) => $q->where('clinic_id', $request->integer('clinic_id')))
            ->whereNotNull('screening_outcome')
            ->groupBy('screening_outcome')
            ->pluck('total', 'screening_outcome')
            ->all();

        $audit->log('admin.usage.viewed');

        return Inertia::render('Admin/Usage', [
            'summary' => [
                'total_measurements' => (clone $sessions)->count(),
                'completed_measurements' => (clone $sessions)->where('status', 'completed')->count(),
                'total_revenue' => $totalRevenue,
                'paid_sessions' => $paidCount,
                'average_per_session' => $paidCount > 0 ? round($totalRevenue / $paidCount, 2) : 0.0,
            ],
            'outcomes' => [
                'normal' => (int) ($outcomes['normal'] ?? 0),
                'borderline' => (int) ($outcomes['borderline'] ?? 0),
                'high_risk' => (int) ($outcomes['high_risk'] ?? 0),
            ],
            'byClinic' => Payment::query()
                ->selectRaw('clinic_id, count(*) as sessions, sum(amount) as revenue')
                ->where('status', 'paid')
                ->groupBy('clinic_id')
                ->with('clinic:id,name,code')
                ->get()
                ->map(fn ($p) => [
                    'clinic_id' => $p->clinic_id,
                    'clinic_name' => $p->clinic?->name ?? '—',
                    'clinic_code' => $p->clinic?->code ?? '—',
                    'sessions' => (int) $p->sessions,
                    'revenue' => (float) $p->revenue,
                ])
                ->all(),
            'recentPayments' => Payment::query()
                ->with(['patient:id,full_name,patient_code', 'clinic:id,name'])
                ->where('status', 'paid')
                ->latest('paid_at')
                ->limit(15)
                ->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'patient_name' => $p->patient?->full_name ?? '—',
                    'patient_code' => $p->patient?->patient_code ?? '—',
                    'clinic_name' => $p->clinic?->name ?? '—',
                    'amount' => (float) $p->amount,
                    'method' => $p->method,
                    'paid_at' => $p->paid_at?->toIso8601String(),
                ])
                ->all(),
            'filters' => [
                'clinic_id' => $request->string('clinic_id')->toString(),
            ],
        ]);
    }
}
