<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Digital Consent Verification') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 24px; }
        .card { max-width: 520px; margin: 40px auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px; box-shadow: 0 4px 16px rgba(15,23,42,.06); }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #dcfce7; color: #166534; }
        .badge-invalid { background: #fee2e2; color: #991b1b; }
        .row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .label { color: #64748b; }
        .val { font-weight: 600; text-align: end; }
    </style>
</head>
<body>
<div class="card">
    @if($valid)
        <span class="badge">✓ Valid Signed Digital Consent / إقرار رقمي موثق وصحيح</span>
        <h2 style="margin: 14px 0 4px;">{{ $schoolName }}</h2>
        <p style="margin: 0 0 18px; font-size: 13px; color: #64748b; font-family: monospace;">{{ $verificationCode }}</p>

        <div class="row"><span class="label">Consent Form / الإقرار</span><span class="val">{{ $consentTitle }}</span></div>
        <div class="row"><span class="label">Student / الطالب</span><span class="val">{{ $studentName }}</span></div>
        <div class="row"><span class="label">Decision / القرار</span><span class="val">{{ $decisionLabel }}</span></div>
        <div class="row"><span class="label">Signed At / تاريخ التوقيع</span><span class="val" dir="ltr">{{ $signedAt }}</span></div>
    @else
        <span class="badge badge-invalid">✕ Invalid Verification Code / رمز تحقق غير صالح</span>
        <h2 style="margin: 14px 0 6px;">Verification Failed</h2>
        <p style="font-size: 14px; color: #64748b;">No signed digital consent record matches this verification code.</p>
    @endif
</div>
</body>
</html>
