<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>Incident Report {{ $incident->incident_number }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #0f172a; margin: 28px; line-height: 1.6; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #1d4ed8; padding-bottom: 12px; margin-bottom: 20px; }
        .box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; margin-bottom: 16px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:16px;">
        <button onclick="window.print()" style="padding:8px 16px;background:#1d4ed8;color:#fff;border:none;border-radius:6px;cursor:pointer;">Print / Save PDF</button>
    </div>
    <div class="header">
        <div>
            <h1 style="margin:0;font-size:20px;color:#1d4ed8;">{{ $school->name_en }} / {{ $school->name_ar }}</h1>
            <div style="font-size:13px;color:#475569;">Official Behavioral Incident Report</div>
        </div>
        <div style="text-align:right;">
            <div style="font-family:monospace;font-size:16px;font-weight:700;">{{ $incident->incident_number }}</div>
            <div style="font-size:12px;">Date: {{ $incident->incident_date->toDateString() }}</div>
        </div>
    </div>

    <div class="box">
        <strong>Incident Type:</strong> {{ $incident->incident_type_text ?: $incident->category?->name_en ?: '—' }}<br>
        <strong>Location:</strong> {{ $incident->location }}<br>
        <strong>Severity:</strong> {{ strtoupper($incident->severity) }} | <strong>Status:</strong> {{ strtoupper($incident->status->value) }}<br>
        <p style="margin-top:10px;"><strong>Description:</strong><br>{{ $incident->description }}</p>
    </div>

    <div class="box">
        <strong>Involved Students:</strong>
        <ul>
            @foreach ($incident->students as $s)
                <li>{{ $s->fullName() }} ({{ $s->student_number ?? '—' }})</li>
            @endforeach
        </ul>
    </div>

    @if ($incident->disciplinaryActions->isNotEmpty())
    <div class="box">
        <strong>Linked Disciplinary Actions:</strong>
        <ul>
            @foreach ($incident->disciplinaryActions as $a)
                <li>{{ $a->actionType?->name_en }} — {{ $a->description }} ({{ $a->action_date->toDateString() }})</li>
            @endforeach
        </ul>
    </div>
    @endif
</body>
</html>
