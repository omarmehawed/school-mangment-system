@extends('pdf.layout')

@section('content')
@php
    $isAr = ($locale ?? 'en') === 'ar';
    $currency = $snapshot['currency_code'] ?? 'EGP';
    $docNo = $snapshot['document_number'] ?? ($document->document_number ?? '-');
    $verifyHash = strtoupper(substr((string) ($document->sha256_hash ?? hash('sha256', (string) $docNo)), 0, 14));
    $channel = $snapshot['payment_channel'] ?? ($snapshot['gateway_code'] ?? null);
    $channelText = match ($channel) {
        'online_gateway' => $isAr ? 'دفع إلكتروني عبر المنصة (بوابة الدفع)' : 'Online Payment via Platform Gateway',
        'parent_portal_card' => $isAr ? 'دفع إلكتروني عبر المنصة — بطاقة بنكية' : 'Online Payment via Platform Gateway — Card',
        'parent_portal_wallet' => $isAr ? 'بوابة ولي الأمر — محفظة إلكترونية' : 'Online Payment via Platform Gateway — Wallet',
        'pos_visa_at_school' => $isAr ? 'دفع بالفيزا عبر ماكينة POS بالمدرسة' : 'Visa Payment via School POS Machine',
        'cash_at_school', 'manual_cash' => $isAr ? 'دفع نقدي (كاش) بالمدرسة' : 'Cash Payment at School',
        default => $isAr ? ($snapshot['payment_method_ar'] ?? $snapshot['payment_method'] ?? '-') : ($snapshot['payment_method'] ?? '-'),
    };
@endphp

<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'رقم الإيصال:' : 'Receipt #:' }}</strong> <span dir="ltr">{{ $docNo }}</span><br>
            <strong>{{ $isAr ? 'مرجع العملية:' : 'Payment Reference:' }}</strong> <span dir="ltr">{{ $snapshot['reference'] ?? '-' }}</span><br>
            @if (!empty($snapshot['provider_reference']))
                <strong>{{ $isAr ? 'مرجع البوابة:' : 'Gateway Reference:' }}</strong> <span dir="ltr">{{ $snapshot['provider_reference'] }}</span><br>
            @endif
            <strong>{{ $isAr ? 'تاريخ التأكيد:' : 'Confirmed At:' }}</strong> <span dir="ltr">{{ $snapshot['confirmed_at'] ?? '-' }}</span>
        </div>
        <div>
            <strong>{{ $isAr ? 'اسم الطالب:' : 'Student Full Name:' }}</strong> {{ $snapshot['student_name'] ?? '-' }}<br>
            @if (!empty($snapshot['grade_class']))
                <strong>{{ $isAr ? 'الصف / الفصل:' : 'Grade / Class:' }}</strong> {{ $snapshot['grade_class'] }}<br>
            @endif
            @if (!empty($snapshot['guardian_name']))
                <strong>{{ $isAr ? 'ولي الأمر:' : 'Guardian:' }}</strong> {{ $snapshot['guardian_name'] }}<br>
            @endif
            <strong>{{ $isAr ? 'رقم الحساب المالي:' : 'Financial Account #:' }}</strong> <span dir="ltr">{{ $snapshot['account_number'] ?? '-' }}</span>
        </div>
    </div>
</div>

<div class="card">
    <div class="grid-2">
        <div>
            <div style="font-size: 11px; color: #475569;">{{ $isAr ? 'المبلغ المستلم' : 'Amount Received' }}</div>
            <div style="font-size: 20px; font-weight: 800; color: #0f172a;" dir="ltr">
                {{ $snapshot['amount'] ?? '0.00' }} {{ $currency }}
            </div>
            @if (isset($snapshot['remaining_balance']))
                <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                    {{ $isAr ? 'الرصيد المتبقي:' : 'Remaining Balance:' }}
                    <strong dir="ltr">{{ $snapshot['remaining_balance'] }} {{ $currency }}</strong>
                </div>
            @endif
        </div>
        <div>
            <div style="font-size: 11px; color: #475569;">{{ $isAr ? 'قناة وطريقة التحصيل' : 'Payment Channel & Traceability' }}</div>
            <div style="margin-top: 3px;">
                <span class="badge">{{ $channelText }}</span>
                @if (!empty($snapshot['gateway_code']) && !in_array($snapshot['gateway_code'], ['cash_at_school', 'pos_visa_at_school'], true))
                    <span style="font-size: 11px; color: #475569; margin-inline-start: 6px;">({{ strtoupper((string) $snapshot['gateway_code']) }})</span>
                @endif
            </div>
            @if (!empty($snapshot['cashier_name']))
                <div style="font-size: 11px; color: #475569; margin-top: 3px;">
                    {{ $isAr ? 'المحصل:' : 'Cashier:' }} <strong>{{ $snapshot['cashier_name'] }}</strong>
                </div>
            @endif
            @if (!empty($snapshot['pos_reference_number']))
                <div style="font-size: 11px; color: #475569; margin-top: 2px;">
                    {{ $isAr ? 'مرجع ماكينة POS:' : 'POS Ref:' }} <span dir="ltr">{{ $snapshot['pos_reference_number'] }}</span>
                </div>
            @endif
            @if (!empty($snapshot['has_pos_slip']))
                <div style="font-size: 10px; color: #047857; margin-top: 2px; font-weight: 600;">
                    ✓ {{ $isAr ? 'تم أرشفة صورة إيصال ماكينة POS بالنظام' : 'POS Machine Slip Archived' }}
                </div>
            @endif
        </div>
    </div>
</div>

@if (!empty($snapshot['allocations']))
<table>
    <thead>
        <tr>
            <th>{{ $isAr ? 'رقم البند' : 'Charge #' }}</th>
            <th>{{ $isAr ? 'الوصف (مصروفات / رحلات / زي / أوراق)' : 'Item Description' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'المبلغ المخصص' : 'Allocated Amount' }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($snapshot['allocations'] as $alloc)
            <tr>
                <td dir="ltr">{{ $alloc['charge_number'] ?? '-' }}</td>
                <td>{{ $isAr ? ($alloc['description_ar'] ?? $alloc['description_en'] ?? '-') : ($alloc['description_en'] ?? '-') }}</td>
                <td style="text-align: end; font-weight: 600;" dir="ltr">{{ $alloc['amount'] ?? '0.00' }} {{ $currency }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif

<div class="qr-row">
    <div style="font-size: 11px; color: #334155;">
        <strong>{{ $isAr ? 'رمز التحقق الرقمي:' : 'Digital Verification Code:' }}</strong>
        <span style="font-family: monospace;" dir="ltr">{{ $verifyHash }}</span><br>
        <span style="color: #64748b;">
            {{ $isAr ? 'يمكن التحقق من صحة هذا الإيصال من خلال إدارة الشؤون المالية بالمدرسة.' : 'Authenticity can be verified via the School Finance Office using this document hash.' }}
        </span>
    </div>
    <svg width="56" height="56" viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg" aria-label="QR Verification">
        <rect width="28" height="28" fill="#ffffff" stroke="#0f172a" stroke-width="1"/>
        <rect x="2" y="2" width="7" height="7" fill="#0f172a"/><rect x="4" y="4" width="3" height="3" fill="#ffffff"/>
        <rect x="19" y="2" width="7" height="7" fill="#0f172a"/><rect x="21" y="4" width="3" height="3" fill="#ffffff"/>
        <rect x="2" y="19" width="7" height="7" fill="#0f172a"/><rect x="4" y="21" width="3" height="3" fill="#ffffff"/>
        <rect x="11" y="11" width="6" height="6" fill="#0f172a"/><rect x="19" y="19" width="4" height="4" fill="#0f172a"/>
        <rect x="12" y="3" width="3" height="3" fill="#0f172a"/><rect x="20" y="12" width="4" height="3" fill="#0f172a"/>
    </svg>
</div>
@endsection
