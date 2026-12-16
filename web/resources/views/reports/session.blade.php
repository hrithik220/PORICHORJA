<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Porichorja — Screening Report {{ $session->patient->patient_code }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            color: #1e293b;
            background: #f8fafc;
            margin: 0;
            padding: 24px;
            font-size: 14px;
            line-height: 1.5;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 32px;
        }
        header { border-bottom: 2px solid #059669; padding-bottom: 16px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 20px; }
        .brand { color: #059669; font-weight: 600; }
        .muted { color: #64748b; font-size: 13px; }
        h2 { font-size: 14px; text-transform: uppercase; letter-spacing: .04em; color: #475569; margin: 24px 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .03em; color: #64748b; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px 24px; }
        .grid div { display: flex; justify-content: space-between; gap: 12px; border-bottom: 1px dashed #e2e8f0; padding: 6px 0; }
        .grid span:first-child { color: #64748b; }
        .grid span:last-child { font-weight: 600; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge.normal { background: #ecfdf5; color: #047857; }
        .badge.borderline { background: #fffbeb; color: #b45309; }
        .badge.high_risk { background: #fff1f2; color: #be123c; }
        .disclaimer {
            margin-top: 24px; padding: 12px 14px;
            background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px;
            color: #92400e; font-size: 13px;
        }
        footer { margin-top: 24px; padding-top: 12px; border-top: 1px solid #e2e8f0; color: #94a3b8; font-size: 12px; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: none; } }
    </style>
</head>
<body>
<div class="sheet">
    <header>
        <div class="brand">PORICHORJA · SHEBA</div>
        <h1>Risk Screening Report</h1>
        <div class="muted">
            Generated {{ now()->format('d M Y, H:i') }}
            @if ($session->completed_at)
                · Measurement taken {{ $session->completed_at->format('d M Y, H:i') }}
            @endif
        </div>
    </header>

    <h2>Patient</h2>
    <div class="grid">
        <div><span>Name</span><span>{{ $session->patient->full_name }}</span></div>
        <div><span>Patient ID</span><span>{{ $session->patient->patient_code }}</span></div>
        <div><span>Age</span><span>{{ $session->patient->age ?? '—' }}</span></div>
        <div><span>Gender</span><span>{{ $session->patient->gender ?? '—' }}</span></div>
        <div><span>Blood group</span><span>{{ $session->patient->blood_group ?? '—' }}</span></div>
        <div><span>Phone</span><span>{{ $session->patient->phone ?? '—' }}</span></div>
    </div>

    <h2>Measurement</h2>
    <div class="grid">
        <div><span>Clinic</span><span>{{ $session->clinic?->name ?? '—' }}</span></div>
        <div><span>Device</span><span>{{ $session->device?->name ?? '—' }}</span></div>
        <div><span>Operator</span><span>{{ $session->operator?->name ?? '—' }}</span></div>
        <div><span>Session ID</span><span>{{ $session->uuid }}</span></div>
    </div>

    <h2>Screening outcome</h2>
    <p>
        <span class="badge {{ $outcome }}">{{ $outcomeLabel }}</span>
        @if ($session->flagged_count > 0)
            <span class="muted">{{ $session->flagged_count }} reading(s) outside the normal range</span>
        @endif
    </p>

    <h2>Readings</h2>
    <table>
        <thead>
        <tr>
            <th>Parameter</th>
            <th class="num">Value</th>
            <th class="num">Normal range</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>{{ $row['label_en'] }}</td>
                <td class="num">{{ $row['value'] ?? '—' }} {{ $row['unit'] }}</td>
                <td class="num">{{ $row['normal_low'] }}–{{ $row['normal_high'] }} {{ $row['unit'] }}</td>
                <td><span class="badge {{ $row['status'] }}">{{ ucfirst(str_replace('_', ' ', $row['status'])) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">No readings were recorded for this session.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="disclaimer">
        <strong>Important:</strong> {{ $disclaimer }}
    </div>

    <footer>
        Screening performed by the rule-based threshold engine
        @if ($session->screening_engine_version)
            (engine: {{ $session->screening_engine }} v{{ $session->screening_engine_version }})
        @endif
        — Porichorja community health screening platform.
    </footer>
</div>
</body>
</html>
