@extends('pdf.layout')

@section('content')
@php
    $isAr = ($locale ?? 'en') === 'ar';
    $currency = $summary['currency_code'] ?? 'EGP';
@endphp

<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'تاريخ التقرير اليومي:' : 'Closing Date:' }}</strong>
            <span dir="ltr">{{ $summary['date'] ?? now()->toDateString() }}</span><br>
            <strong>{{ $isAr ? 'أعدّه:' : 'Prepared By:' }}</strong>
            {{ $summary['prepared_by'] ?? '-' }}
        </div>
        <div>
            <strong>{{ $isAr ? 'إجمالي التحصيل اليومي:' : 'Grand Total Collected:' }}</strong>
            <span dir="ltr" style="font-size: 16px; font-weight: 800; color: #0f172a;">
                {{ $summary['grand_total'] ?? '0.00' }} {{ $currency }}
            </span><br>
            <strong>{{ $isAr ? 'إجمالي عدد العمليات:' : 'Total Transactions:' }}</strong>
            <span dir="ltr">{{ $summary['total_count'] ?? 0 }}</span>
        </div>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>{{ $isAr ? 'قناة التحصيل' : 'Collection Channel' }}</th>
            <th style="text-align: center;">{{ $isAr ? 'عدد العمليات' : 'Transactions' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'الإجمالي' : 'Total Amount' }}</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>{{ $isAr ? 'النقدي في خزنة المدرسة (كاش)' : 'Physical Cash in Drawer (Cash at School)' }}</strong></td>
            <td style="text-align: center;" dir="ltr">{{ $summary['cash']['count'] ?? 0 }}</td>
            <td style="text-align: end; font-weight: 700;" dir="ltr">{{ $summary['cash']['total'] ?? '0.00' }} {{ $currency }}</td>
        </tr>
        <tr>
            <td><strong>{{ $isAr ? 'فيزا ماكينة POS بالمدرسة (منفصل عن الكاش)' : 'School POS Visa Machine (Separate from Cash)' }}</strong></td>
            <td style="text-align: center;" dir="ltr">{{ $summary['pos_visa']['count'] ?? 0 }}</td>
            <td style="text-align: end; font-weight: 700;" dir="ltr">{{ $summary['pos_visa']['total'] ?? '0.00' }} {{ $currency }}</td>
        </tr>
        <tr>
            <td><strong>{{ $isAr ? 'الدفع الإلكتروني عبر المنصة (بوابة الدفع)' : 'Online Payment via Platform Gateway' }}</strong></td>
            <td style="text-align: center;" dir="ltr">{{ $summary['online']['count'] ?? 0 }}</td>
            <td style="text-align: end; font-weight: 700;" dir="ltr">{{ $summary['online']['total'] ?? '0.00' }} {{ $currency }}</td>
        </tr>
    </tbody>
</table>

<div class="box" style="margin-top: 16px; font-size: 11px; color: #475569;">
    {{ $isAr
        ? 'ملاحظة: يتم فصل متحصلات ماكينة POS بالفيزا والدفع الإلكتروني عن النقدية الفعلية في الخزنة لتسهيل المطابقة اليومية.'
        : 'Note: School POS Visa and Online Gateway collections are tracked separately from physical cash in drawer for accurate daily reconciliation.' }}
</div>
@endsection
