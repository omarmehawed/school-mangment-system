@php
    $schoolProfile = \App\Modules\SchoolSetup\Models\SchoolProfile::query()->with('branding')->first();
    $resolvedPrimary = $primaryColor ?? $schoolProfile?->branding?->primary_color ?? '#1d4ed8';
    $resolvedSchoolName = $schoolName ?? ($locale === 'ar' ? ($schoolProfile?->name_ar ?? config('app.name')) : ($schoolProfile?->name_en ?? config('app.name')));
    $logoDataUri = null;
    $logoPath = $schoolProfile?->branding?->main_logo_path;
    if (is_string($logoPath) && $logoPath !== '') {
        $candidates = [
            storage_path('app/public/' . ltrim($logoPath, '/')),
            storage_path('app/' . ltrim($logoPath, '/')),
            public_path('storage/' . ltrim($logoPath, '/')),
        ];
        foreach ($candidates as $absPath) {
            if (is_file($absPath) && is_readable($absPath)) {
                $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'svg' => 'image/svg+xml',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    default => 'image/png',
                };
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absPath));
                break;
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $locale ?? 'en' }}" dir="{{ ($dir ?? (($locale ?? 'en') === 'ar' ? 'rtl' : 'ltr')) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? $resolvedSchoolName }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "Noto Sans Arabic", "DejaVu Sans", "Segoe UI", Arial, sans-serif;
            color: #0f172a;
            font-size: 12px;
            line-height: 1.55;
            margin: 0;
            unicode-bidi: embed;
        }
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid {{ $resolvedPrimary }};
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .brand-wrap { display: flex; align-items: center; gap: 12px; }
        .brand-logo { width: 52px; height: 52px; object-fit: contain; border-radius: 8px; border: 1px solid #e2e8f0; padding: 3px; background: #fff; }
        .school-title { font-size: 17px; font-weight: 700; color: {{ $resolvedPrimary }}; }
        .doc-title { font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px; }
        .meta { color: #475569; font-size: 11px; text-align: end; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #e2e8f0; padding: 7px 9px; text-align: start; vertical-align: top; }
        th { background: #f8fafc; font-weight: 700; color: #334155; font-size: 11.5px; }
        .box { border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-bottom: 12px; background: #ffffff; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .card { border: 1.5px solid {{ $resolvedPrimary }}; border-radius: 8px; padding: 12px 14px; margin-bottom: 12px; background: #f8fafc; page-break-inside: avoid; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 600; background: #e0f2fe; color: #0369a1; }
        .qr-row { display: flex; justify-content: space-between; align-items: center; gap: 14px; margin-top: 14px; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 10px 12px; page-break-inside: avoid; }
        .doc-footer { margin-top: 22px; border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 10px; color: #64748b; display: flex; justify-content: space-between; }
    </style>
</head>
<body>
    <header class="doc-header">
        <div class="brand-wrap">
            @if ($logoDataUri)
                <img src="{{ $logoDataUri }}" alt="{{ $resolvedSchoolName }}" class="brand-logo" />
            @endif
            <div>
                <div class="school-title">{{ $resolvedSchoolName }}</div>
                <div class="doc-title">{{ $title ?? '' }}</div>
            </div>
        </div>
        <div class="meta">
            <div>{{ ($locale ?? 'en') === 'ar' ? 'تاريخ الإصدار:' : 'Generated:' }} {{ $generatedAt ?? now()->format('Y-m-d H:i') }}</div>
            @if ($schoolProfile?->code)
                <div>{{ $schoolProfile->code }}</div>
            @endif
        </div>
    </header>

    @yield('content')

    <footer class="doc-footer">
        <span>{{ $resolvedSchoolName }}</span>
        <span>{{ ($locale ?? 'en') === 'ar' ? 'وثيقة مالية رسمية صادرة من النظام المدرسي' : 'Official School Financial Document' }}</span>
    </footer>
</body>
</html>
