@extends('pdf.layout')

@section('content')
@php($isAr = ($locale ?? 'en') === 'ar')
<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'رقم الإيصال:' : 'Receipt #:' }}</strong> {{ $snapshot['document_number'] ?? $document->document_number }}<br>
            <strong>{{ $isAr ? 'مرجع العملية:' : 'Payment Reference:' }}</strong> {{ $snapshot['reference'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'تاريخ التأكيد:' : 'Confirmed At:' }}</strong> {{ $snapshot['confirmed_at'] ?? '-' }}
        </div>
        <div>
            <strong>{{ $isAr ? 'الطالب:' : 'Student:' }}</strong> {{ $snapshot['student_name'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'رقم الحساب:' : 'Account #:' }}</strong> {{ $snapshot['account_number'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'طريقة الدفع:' : 'Payment Method:' }}</strong> {{ $isAr ? ($snapshot['payment_method_ar'] ?? $snapshot['payment_method'] ?? '-') : ($snapshot['payment_method'] ?? '-') }}
        </div>
    </div>
</div>

<div class="card">
    <strong>{{ $isAr ? 'المبلغ المستلم:' : 'Amount Received:' }}</strong>
    <span style="font-size: 16px; font-weight: 700;">{{ $snapshot['amount'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}</span>
</div>

@if (!empty($snapshot['allocations']))
<table>
    <thead>
        <tr>
            <th>{{ $isAr ? 'رقم البند' : 'Charge #' }}</th>
            <th>{{ $isAr ? 'الوصف' : 'Description' }}</th>
            <th>{{ $isAr ? 'المبلغ المخصص' : 'Allocated Amount' }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($snapshot['allocations'] as $alloc)
            <tr>
                <td>{{ $alloc['charge_number'] ?? '-' }}</td>
                <td>{{ $isAr ? ($alloc['description_ar'] ?? $alloc['description_en'] ?? '-') : ($alloc['description_en'] ?? '-') }}</td>
                <td>{{ $alloc['amount'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif
@endsection
