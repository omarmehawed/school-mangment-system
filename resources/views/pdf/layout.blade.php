<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? $schoolName }}</title>
    <style>
        @page { size: A4; margin: 16mm; }
        body { font-family: "DejaVu Sans", "Noto Sans Arabic", Arial, sans-serif; color: #111827; font-size: 12.5px; line-height: 1.5; margin: 0; }
        .doc-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid {{ $primaryColor }}; padding-bottom: 10px; margin-bottom: 18px; }
        .school-title { font-size: 17px; font-weight: 700; color: {{ $primaryColor }}; }
        .doc-title { font-size: 15px; font-weight: 700; margin-top: 2px; }
        .meta { color: #4b5563; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: start; }
        th { background: #f3f4f6; font-weight: 600; }
        .box { border: 1px solid #d1d5db; border-radius: 6px; padding: 12px; margin-bottom: 12px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .card { border: 1.5px solid {{ $primaryColor }}; border-radius: 8px; padding: 12px; margin-bottom: 12px; page-break-inside: avoid; }
        .doc-footer { margin-top: 24px; border-top: 1px solid #e5e7eb; padding-top: 8px; font-size: 10.5px; color: #6b7280; display: flex; justify-content: space-between; }
    </style>
</head>
<body>
    <header class="doc-header">
        <div>
            <div class="school-title">{{ $schoolName }}</div>
            <div class="doc-title">{{ $title ?? '' }}</div>
        </div>
        <div class="meta">{{ $generatedAt ?? now()->format('Y-m-d H:i') }}</div>
    </header>
    @yield('content')
    <footer class="doc-footer">
        <span>{{ $schoolName }}</span>
        <span>{{ $locale === 'ar' ? 'وثيقة رسمية صادرة من النظام' : 'Official System Document' }}</span>
    </footer>
</body>
</html>
