@extends('pdf.layout')

@section('content')
@php($isAr = ($locale ?? 'en') === 'ar')
<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'رقم إشعار الاسترداد:' : 'Refund Note #:' }}</strong> {{ $snapshot['document_number'] ?? $document->document_number }}<br>
            <strong>{{ $isAr ? 'رقم الاسترداد:' : 'Refund #:' }}</strong> {{ $snapshot['refund_number'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'مرجع الدفع الأصلي:' : 'Original Payment Ref:' }}</strong> {{ $snapshot['payment_reference'] ?? '-' }}
        </div>
        <div>
            <strong>{{ $isAr ? 'الطالب:' : 'Student:' }}</strong> {{ $snapshot['student_name'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'نوع الاسترداد:' : 'Refund Type:' }}</strong> {{ $snapshot['refund_type'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'تاريخ التنفيذ:' : 'Completed At:' }}</strong> {{ $snapshot['completed_at'] ?? '-' }}
        </div>
    </div>
</div>

<div class="card">
    <strong>{{ $isAr ? 'المبلغ المسترد:' : 'Refunded Amount:' }}</strong>
    <span style="font-size: 16px; font-weight: 700;">{{ $snapshot['amount'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}</span><br>
    <strong>{{ $isAr ? 'السبب:' : 'Reason:' }}</strong> {{ $snapshot['reason'] ?? '-' }}
</div>
@endsection
