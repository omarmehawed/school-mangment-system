<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: Arial, Tahoma, sans-serif; margin: 24px; color: #111827; font-size: 13px; }
        header { display: flex; justify-content: space-between; align-items: baseline; border-bottom: 2px solid #111827; padding-bottom: 10px; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 18px; }
        .meta { color: #4b5563; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: start; }
        th { background: #f3f4f6; font-weight: 600; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print { display: none; } body { margin: 12px; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()" style="padding:6px 14px;cursor:pointer;">
            {{ $locale === 'ar' ? 'طباعة / حفظ كـ PDF' : 'Print / Save as PDF' }}
        </button>
    </div>
    <header>
        <div>
            <h1>{{ $title }}</h1>
            <div class="meta">{{ $schoolName }}</div>
        </div>
        <div class="meta">{{ $date }}</div>
    </header>
    <table>
        <thead>
            <tr>
                @foreach ($headers as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" style="text-align:center;color:#6b7280;">
                        {{ $locale === 'ar' ? 'لا توجد سجلات' : 'No records found' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
