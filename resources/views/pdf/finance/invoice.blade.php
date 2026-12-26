@extends('pdf.layout')

@section('content')
@php
    $isAr = ($locale ?? 'en') === 'ar';
    $currency = $snapshot['currency_code'] ?? 'EGP';
    $docNo = $snapshot['document_number'] ?? ($document->document_number ?? '-');
    $verifyHash = strtoupper(substr((string) ($document->sha256_hash ?? hash('sha256', (string) $docNo)), 0, 14));
@endphp

<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'رقم الفاتورة:' : 'Invoice #:' }}</strong> <span dir="ltr">{{ $snapshot['invoice_number'] ?? '-' }}</span><br>
            <strong>{{ $isAr ? 'رقم الوثيقة:' : 'Document #:' }}</strong> <span dir="ltr">{{ $docNo }}</span><br>
            <strong>{{ $isAr ? 'الحالة:' : 'Status:' }}</strong> <span class="badge">{{ $snapshot['status'] ?? '-' }}</span>
        </div>
        <div>
            <strong>{{ $isAr ? 'اسم الطالب:' : 'Student:' }}</strong> {{ $snapshot['student_name'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'تاريخ الإصدار:' : 'Issue Date:' }}</strong> <span dir="ltr">{{ $snapshot['issue_date'] ?? '-' }}</span><br>
            <strong>{{ $isAr ? 'تاريخ الاستحقاق:' : 'Due Date:' }}</strong> <span dir="ltr">{{ $snapshot['due_date'] ?? '-' }}</span>
        </div>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>{{ $isAr ? 'الوصف' : 'Description' }}</th>
            <th>{{ $isAr ? 'الكمية' : 'Qty' }}</th>
            <th>{{ $isAr ? 'سعر الوحدة' : 'Unit Price' }}</th>
            <th>{{ $isAr ? 'الخصم' : 'Discount' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'الإجمالي' : 'Line Total' }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach (($snapshot['items'] ?? []) as $item)
            <tr>
                <td>{{ $isAr ? ($item['description_ar'] ?? $item['description'] ?? '-') : ($item['description'] ?? '-') }}</td>
                <td dir="ltr">{{ $item['quantity'] ?? 1 }}</td>
                <td dir="ltr">{{ $item['unit_price'] ?? '0.00' }}</td>
                <td dir="ltr">{{ $item['discount_amount'] ?? '0.00' }}</td>
                <td style="text-align: end; font-weight: 600;" dir="ltr">{{ $item['line_total'] ?? '0.00' }} {{ $currency }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="card" style="margin-top: 14px;">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'المجموع الفرعي:' : 'Subtotal:' }}</strong> <span dir="ltr">{{ $snapshot['subtotal'] ?? '0.00' }} {{ $currency }}</span><br>
            <strong>{{ $isAr ? 'إجمالي الخصم:' : 'Discount Total:' }}</strong> <span dir="ltr">{{ $snapshot['discount_total'] ?? '0.00' }} {{ $currency }}</span><br>
            <strong>{{ $isAr ? 'الإجمالي المستحق:' : 'Total Amount:' }}</strong> <span dir="ltr">{{ $snapshot['total_amount'] ?? '0.00' }} {{ $currency }}</span>
        </div>
        <div>
            <strong>{{ $isAr ? 'المدفوع:' : 'Paid:' }}</strong> <span style="color: #047857; font-weight: 700;" dir="ltr">{{ $snapshot['paid_amount'] ?? '0.00' }} {{ $currency }}</span><br>
            <strong>{{ $isAr ? 'المتبقي للسداد:' : 'Remaining Balance:' }}</strong> <span style="color: #b91c1c; font-weight: 700; font-size: 14px;" dir="ltr">{{ $snapshot['outstanding_amount'] ?? '0.00' }} {{ $currency }}</span>
        </div>
    </div>
</div>

<div class="qr-row">
    <div style="font-size: 11px; color: #334155;">
        <strong>{{ $isAr ? 'رمز التحقق الرقمي:' : 'Verification Code:' }}</strong>
        <span style="font-family: monospace;" dir="ltr">{{ $verifyHash }}</span>
    </div>
    <svg width="48" height="48" viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg" aria-label="QR Verification">
        <rect width="28" height="28" fill="#ffffff" stroke="#0f172a" stroke-width="1"/>
        <rect x="2" y="2" width="7" height="7" fill="#0f172a"/><rect x="4" y="4" width="3" height="3" fill="#ffffff"/>
        <rect x="19" y="2" width="7" height="7" fill="#0f172a"/><rect x="21" y="4" width="3" height="3" fill="#ffffff"/>
        <rect x="2" y="19" width="7" height="7" fill="#0f172a"/><rect x="4" y="21" width="3" height="3" fill="#ffffff"/>
        <rect x="11" y="11" width="6" height="6" fill="#0f172a"/><rect x="19" y="19" width="4" height="4" fill="#0f172a"/>
    </svg>
</div>
@endsection
