<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Document Verification</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; display: flex; justify-content: center; padding: 48px 16px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; max-width: 480px; width: 100%; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600; }
        .valid { background: #dcfce7; color: #166534; }
        .invalid { background: #fee2e2; color: #991b1b; }
        dl { margin-top: 16px; }
        dt { font-size: 12px; color: #64748b; margin-top: 10px; }
        dd { margin: 2px 0 0; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge {{ !empty($valid) ? 'valid' : 'invalid' }}">
            {{ !empty($valid) ? 'Verified Authentic Document' : 'Invalid / Revoked Document' }}
        </span>
        @if(!empty($document_number))
            <dl>
                <dt>Document Number</dt>
                <dd>{{ $document_number }}</dd>
                <dt>Document Type</dt>
                <dd>{{ $document_type ?? '-' }}</dd>
                <dt>Academic Year</dt>
                <dd>{{ $academic_year ?? '-' }}</dd>
                <dt>Status</dt>
                <dd>{{ $status ?? '-' }}</dd>
                <dt>Issued At</dt>
                <dd>{{ $issued_at ?? '-' }}</dd>
                @if(!empty($revoked_reason))
                    <dt>Revocation Reason</dt>
                    <dd>{{ $revoked_reason }}</dd>
                @endif
            </dl>
        @else
            <p>{{ $message ?? 'Document verification token is invalid.' }}</p>
        @endif
    </div>
</body>
</html>
