<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>Application {{ $application->application_number }} — {{ $school->name_en }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #0f172a; margin: 24px; line-height: 1.5; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1d4ed8; padding-bottom: 16px; margin-bottom: 20px; }
        .school-title { font-size: 20px; font-weight: 700; color: #1d4ed8; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; background: #eff6ff; color: #1d4ed8; font-weight: 600; font-size: 12px; }
        .section { margin-bottom: 18px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; page-break-inside: avoid; }
        .section h2 { margin: 0 0 10px 0; font-size: 15px; color: #1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 16px; font-size: 13px; }
        .label { color: #64748b; font-size: 11px; text-transform: uppercase; }
        .val { font-weight: 600; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { margin: 10px; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;background:#1d4ed8;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:600;">
            Print / Save as PDF
        </button>
    </div>

    <div class="header">
        <div>
            <div class="school-title">{{ $school->name_en }} / {{ $school->name_ar }}</div>
            <div style="font-size:12px;color:#475569;">{{ $school->email }} &bull; {{ $school->primary_phone }}</div>
            <div style="font-size:13px;margin-top:4px;">Academic Year: <strong>{{ $application->academicYear?->name_en }}</strong></div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:12px;color:#64748b;">Application Number</div>
            <div style="font-size:18px;font-weight:700;font-family:monospace;">{{ $application->application_number }}</div>
            <span class="badge">{{ strtoupper($application->status->value) }}</span>
        </div>
    </div>

    @php
        $student = (array) ($payload['student'] ?? []);
        $contacts = (array) ($payload['contacts'] ?? []);
        $address = (array) ($payload['address'] ?? []);
        $prev = (array) ($payload['previous_school'] ?? []);
        $health = (array) ($payload['health'] ?? []);
        $guardians = (array) ($payload['guardians'] ?? []);
        $emergency = (array) ($payload['emergency_contact'] ?? []);
        $services = (array) ($payload['services'] ?? []);
    @endphp

    <div class="section">
        <h2>1. Student Information</h2>
        <div class="grid">
            <div><div class="label">Student Name</div><div class="val">{{ $student['first_name'] ?? '—' }}</div></div>
            <div><div class="label">Father's Full Name</div><div class="val">{{ $student['father_full_name'] ?? '—' }}</div></div>
            <div><div class="label">National ID</div><div class="val">{{ $student['national_id'] ?? '—' }}</div></div>
            <div><div class="label">Date of Birth</div><div class="val">{{ $student['date_of_birth'] ?? '—' }}</div></div>
            <div><div class="label">Place of Birth</div><div class="val">{{ $student['place_of_birth'] ?? '—' }}</div></div>
            <div><div class="label">Gender</div><div class="val">{{ $student['gender'] ?? '—' }}</div></div>
            <div><div class="label">Nationality</div><div class="val">{{ $student['nationality'] ?? 'Egyptian' }}</div></div>
            <div><div class="label">Religion</div><div class="val">{{ $student['religion'] ?? '—' }}</div></div>
            <div><div class="label">Educational System</div><div class="val">{{ $application->educationalSystem?->name_en ?? 'Default' }}</div></div>
            <div><div class="label">Grade Level</div><div class="val">{{ $application->requestedGradeLevel?->name_en ?? '—' }}</div></div>
            <div><div class="label">Second Language</div><div class="val">{{ $student['second_language'] ?? '—' }}</div></div>
            <div><div class="label">Enrollment Type</div><div class="val">{{ $student['enrollment_type'] ?? 'new' }}</div></div>
        </div>
    </div>

    <div class="section">
        <h2>2. Contact & Residential Address</h2>
        <div class="grid">
            <div><div class="label">Father Phone / WhatsApp</div><div class="val">{{ $contacts['father_phone'] ?? '—' }} / {{ $contacts['father_whatsapp'] ?? '—' }}</div></div>
            <div><div class="label">Mother Phone / WhatsApp</div><div class="val">{{ $contacts['mother_phone'] ?? '—' }} / {{ $contacts['mother_whatsapp'] ?? '—' }}</div></div>
            <div><div class="label">Father Email</div><div class="val">{{ $contacts['father_email'] ?? '—' }}</div></div>
            <div><div class="label">Mother Email</div><div class="val">{{ $contacts['mother_email'] ?? '—' }}</div></div>
            <div><div class="label">Location</div><div class="val">{{ implode(', ', array_filter([$address['country'] ?? '', $address['governorate'] ?? '', $address['city'] ?? '', $address['area'] ?? ''])) ?: '—' }}</div></div>
            <div><div class="label">Street / Building / Floor / Apt</div><div class="val">{{ implode(', ', array_filter([$address['street_name'] ?? '', $address['building_number'] ?? '', $address['floor_number'] ?? '', $address['apartment_number'] ?? ''])) ?: '—' }}</div></div>
            <div><div class="label">Nearest Landmark</div><div class="val">{{ $address['nearest_landmark'] ?? '—' }}</div></div>
            <div><div class="label">Bus Service</div><div class="val">{{ !empty($services['wants_bus_service']) ? 'Yes — ' . ($services['bus_pickup_point'] ?? '') : 'No' }}</div></div>
        </div>
    </div>

    @if (!empty($prev['school_name']) || !empty($health['blood_type']) || !empty($health['allergies_or_chronic']) || !empty($health['requires_special_support']))
    <div class="section">
        <h2>3. Previous School & Health / Inclusion</h2>
        <div class="grid">
            <div><div class="label">Previous School</div><div class="val">{{ $prev['school_name'] ?? '—' }} ({{ $prev['school_type'] ?? '—' }})</div></div>
            <div><div class="label">Last Completed Grade / Year</div><div class="val">{{ $prev['last_grade_name'] ?? '—' }} / {{ $prev['last_academic_year'] ?? '—' }}</div></div>
            <div><div class="label">Blood Type</div><div class="val">{{ $health['blood_type'] ?? '—' }}</div></div>
            <div><div class="label">Allergies / Chronic Conditions</div><div class="val">{{ $health['allergies_or_chronic'] ?? 'None' }}</div></div>
            <div style="grid-column:span 2;"><div class="label">Special Educational Support</div><div class="val">{{ !empty($health['requires_special_support']) ? ($health['special_support_summary'] ?? 'Yes') : 'No' }}</div></div>
        </div>
    </div>
    @endif

    <div class="section">
        <h2>4. Guardians & Emergency Contact</h2>
        @foreach ($guardians as $idx => $g)
            <div style="margin-bottom:8px;padding-bottom:8px;border-bottom:1px dashed #e2e8f0;">
                <strong>{{ $g['full_four_part_name'] ?? ('Guardian #' . ($idx + 1)) }}</strong>
                ({{ $g['relationship_type'] ?? 'guardian' }})
                @if (!empty($g['is_primary_communicator'])) &bull; Primary Communication @endif
                @if (!empty($g['is_financial_responsible'])) &bull; Financial Responsibility @endif
                <div style="font-size:12px;color:#475569;">
                    ID: {{ $g['national_id'] ?? '—' }} | Phone: {{ $g['primary_phone'] ?? '—' }} | Email: {{ $g['email'] ?? '—' }} | Job: {{ $g['job_title'] ?? $g['occupation'] ?? '—' }} ({{ $g['company_name'] ?? '—' }})
                </div>
            </div>
        @endforeach
        @if (!empty($emergency['contact_name']))
            <div style="font-size:13px;"><strong>Emergency Contact:</strong> {{ $emergency['contact_name'] }} ({{ $emergency['relationship'] ?? '' }}) — {{ $emergency['primary_phone'] ?? '' }}</div>
        @endif
    </div>

    <div class="section">
        <h2>5. Uploaded Documents ({{ $application->applicationDocuments->count() }})</h2>
        @if ($application->applicationDocuments->isEmpty())
            <div style="font-size:13px;color:#64748b;">No documents uploaded yet.</div>
        @else
            <ul style="margin:0;padding-inline-start:18px;font-size:13px;">
                @foreach ($application->applicationDocuments as $doc)
                    <li><strong>{{ $doc->label }}</strong> ({{ $doc->side }}) — {{ $doc->original_filename }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="section">
        <h2>6. Declarations & Consent</h2>
        <div style="font-size:12px;color:#334155;">
            Terms Version: <strong>{{ $application->accepted_terms_version ?? $settings->terms_version }}</strong>
            @if ($application->consents_accepted_at)
                &bull; Confirmed at: <strong>{{ $application->consents_accepted_at->format('Y-m-d H:i') }}</strong>
            @endif
        </div>
    </div>
</body>
</html>
