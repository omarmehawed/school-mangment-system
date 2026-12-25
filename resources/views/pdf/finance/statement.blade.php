@extends('pdf.layout')

@section('content')
@php($isAr = ($locale ?? 'en') === 'ar')
<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'رقم الكشف:' : 'Statement #:' }}</strong> {{ $snapshot['document_number'] ?? $document->document_number }}<br>
            <strong>{{ $isAr ? 'رقم الحساب:' : 'Account #:' }}</strong> {{ $snapshot['account_number'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'الطالب:' : 'Student:' }}</strong> {{ $snapshot['student_name'] ?? '-' }}
        </div>
        <div>
            <strong>{{ $isAr ? 'إجمالي المستحق:' : 'Total Charged:' }}</strong> {{ $snapshot['total_charged'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}<br>
            <strong>{{ $isAr ? 'إجمالي الخصومات:' : 'Total Discounted:' }}</strong> {{ $snapshot['total_discounted'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}<br>
            <strong>{{ $isAr ? 'إجمالي المدفوع:' : 'Total Paid:' }}</strong> {{ $snapshot['total_paid'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}<br>
            <strong>{{ $isAr ? 'الرصيد المتبقي:' : 'Current Balance:' }}</strong> {{ $snapshot['balance'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}
        </div>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>{{ $isAr ? 'رقم البند' : 'Charge #' }}</th>
            <th>{{ $isAr ? 'الوصف' : 'Description' }}</th>
            <th>{{ $isAr ? 'المبلغ النهائي' : 'Final Amount' }}</th>
            <th>{{ $isAr ? 'المدفوع' : 'Paid' }}</th>
            <th>{{ $isAr ? 'المتبقي' : 'Remaining' }}</th>
            <th>{{ $isAr ? 'الحالة' : 'Status' }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach (($snapshot['charges'] ?? []) as $charge)
            <tr>
                <td>{{ $charge['charge_number'] ?? '-' }}</td>
                <td>{{ $isAr ? ($charge['description_ar'] ?? $charge['description_en'] ?? '-') : ($charge['description_en'] ?? '-') }}</td>
                <td>{{ $charge['final_amount'] ?? '0.00' }}</td>
                <td>{{ $charge['paid_amount'] ?? '0.00' }}</td>
                <td>{{ $charge['remaining_amount'] ?? '0.00' }}</td>
                <td>{{ $charge['status'] ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endsection
