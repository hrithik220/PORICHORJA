<?php

/**
 * Prints the most recent measurement session with its readings.
 *
 * Used to verify that a simulator upload reached PostgreSQL and was screened.
 *
 *   php scripts/show_latest_session.php
 */

require __DIR__.'/../web/vendor/autoload.php';

$app = require_once __DIR__.'/../web/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\MeasurementSession;

$session = MeasurementSession::with(['readings', 'patient'])->latest('id')->first();

if (! $session) {
    echo "No measurement session found.\n";
    exit(1);
}

echo "session_id:  {$session->id}\n";
echo "patient:     {$session->patient?->full_name} ({$session->patient?->patient_code})\n";
echo "status:      {$session->status}\n";
echo "outcome:     {$session->screening_outcome}\n";
echo "engine:      {$session->screening_engine} v{$session->screening_engine_version}\n";
echo "flagged:     {$session->flagged_count}\n";
echo "screened_at: {$session->screened_at}\n";

if ($session->screening_error) {
    echo "error:       {$session->screening_error}\n";
}

// The column holds the whole screening response, so the per-parameter array
// sits under the "results" key.
$results = collect($session->screening_results['results'] ?? [])
    ->filter(fn ($result) => is_array($result))
    ->keyBy(fn (array $result) => $result['parameter'] ?? '');

echo "readings:    ".$session->readings->count()."\n";

foreach ($session->readings as $reading) {
    $result = $results->get($reading->parameter, []);

    printf(
        "  %-22s %8s %-8s %-12s %s\n",
        $reading->parameter,
        $reading->value,
        $result['unit'] ?? '',
        $result['status'] ?? '',
        sprintf(
            'normal %s-%s',
            $result['normal_low'] ?? '?',
            $result['normal_high'] ?? '?',
        ),
    );
}
