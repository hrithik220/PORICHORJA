<?php

namespace App\Http\Controllers;

use App\Models\MeasurementSession;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;

/**
 * Downloadable screening report for a single measurement session.
 *
 * The report is rendered as printable HTML so it can be opened in any browser
 * and printed or saved as PDF without extra dependencies.
 */
class ReportController extends Controller
{
    public function show(Request $request, MeasurementSession $session, AuditLogger $audit): Response
    {
        $this->authorize('view', $session);

        $session->load([
            'patient:id,full_name,patient_code,age,gender,blood_group,phone',
            'clinic:id,name,code,address,contact_phone',
            'device:id,name,serial_number',
            'operator:id,name',
            'readings',
        ]);

        $audit->log('report.downloaded', $session, [
            'patient_code' => $session->patient->patient_code,
        ]);

        $results = collect($session->screening_results['results'] ?? []);
        $readingsByParameter = $session->readings->keyBy('parameter');

        $rows = $results->map(function ($r) use ($readingsByParameter) {
            $reading = $readingsByParameter->get($r['parameter']);

            return [
                'parameter' => $r['parameter'],
                'label_en' => $r['label_en'] ?? $r['parameter'],
                'label_bn' => $r['label_bn'] ?? $r['parameter'],
                'unit' => $r['unit'] ?? '',
                'value' => $reading ? (float) $reading->value : ($r['value'] ?? null),
                'normal_low' => $r['normal_low'] ?? null,
                'normal_high' => $r['normal_high'] ?? null,
                'status' => $r['status'] ?? 'normal',
                'recorded_at' => $reading?->recorded_at,
            ];
        })->values();

        $html = View::make('reports.session', [
            'session' => $session,
            'rows' => $rows,
            'outcome' => $session->screening_outcome ?? 'pending',
            'outcomeLabel' => match ($session->screening_outcome) {
                'normal' => 'Normal',
                'borderline' => 'Borderline',
                'high_risk' => 'High risk',
                default => 'Not screened yet',
            },
            'disclaimer' => 'This report shows risk screening results only. '
                .'It is not a diagnosis. Please consult a qualified doctor for medical advice.',
        ])->render();

        $filename = sprintf(
            'screening-report-%s-%s.html',
            $session->patient->patient_code,
            $session->uuid,
        );

        return new Response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
