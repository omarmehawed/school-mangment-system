<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title')</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 16px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 32px; max-width: 440px; width: 100%; text-align: center; box-shadow: 0 2px 10px rgba(15,23,42,0.05); }
        .badge { display: inline-block; background: #eff6ff; color: #1d4ed8; font-family: monospace; font-weight: 700; font-size: 13px; padding: 4px 10px; border-radius: 999px; }
        h1 { font-size: 20px; margin: 12px 0 8px; }
        p { font-size: 14px; color: #475569; margin: 0 0 20px; }
        a { display: inline-block; background: #1d4ed8; color: #fff; text-decoration: none; font-size: 13px; font-weight: 600; padding: 8px 16px; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">HTTP @yield('code')</span>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="/dashboard">{{ app()->getLocale() === 'ar' ? 'العودة للرئيسية' : 'Back to Dashboard' }}</a>
    </div>
</body>
</html>
