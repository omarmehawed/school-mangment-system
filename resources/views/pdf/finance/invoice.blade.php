@extends('pdf.layout')

@section('content')
@php($isAr = ($locale ?? 'en') === 'ar')
<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'رقم الفاتورة:' : 'Invoice #:' }}</strong> {{ $snapshot['invoice_number'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'رقم الوثيقة:' : 'Document #:' }}</strong> {{ $snapshot['document_number'] ?? $document->document_number }}<br>
            <strong>{{ $isAr ? 'الحالة:' : 'Status:' }}</strong> {{ $snapshot['status'] ?? '-' }}
        </div>
        <div>
            <strong>{{ $isAr ? 'الطالب:' : 'Student:' }}</strong> {{ $snapshot['student_name'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'تاريخ الإصدار:' : 'Issue Date:' }}</strong> {{ $snapshot['issue_date'] ?? '-' }}<br>
            <strong>{{ $isAr ? 'تاريخ الاستحقاق:' : 'Due Date:' }}</strong> {{ $snapshot['due_date'] ?? '-' }}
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
            <th>{{ $isAr ? 'الإجمالي' : 'Line Total' }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach (($snapshot['items'] ?? []) as $item)
            <tr>
                <td>{{ $isAr ? ($item['description_ar'] ?? $item['description'] ?? '-') : ($item['description'] ?? '-') }}</td>
                <td>{{ $item['quantity'] ?? 1 }}</td>
                <td>{{ $item['unit_price'] ?? '0.00' }}</td>
                <td>{{ $item['discount_amount'] ?? '0.00' }}</td>
                <td>{{ $item['line_total'] ?? '0.00' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="box" style="margin-top: 14px;">
    <strong>{{ $isAr ? 'المجموع الفرعي:' : 'Subtotal:' }}</strong> {{ $snapshot['subtotal'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}<br>
    <strong>{{ $isAr ? 'إجمالي الخصم:' : 'Discount Total:' }}</strong> {{ $snapshot['discount_total'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}<br>
    <strong>{{ $isAr ? 'الإجمالي المستحق:' : 'Total Amount:' }}</strong> {{ $snapshot['total_amount'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}<br>
    <strong>{{ $isAr ? 'المدفوع:' : 'Paid:' }}</strong> {{ $snapshot['paid_amount'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}<br>
    <strong>{{ $isAr ? 'المتبقي:' : 'Outstanding:' }}</strong> {{ $snapshot['outstanding_amount'] ?? '0.00' }} {{ $snapshot['currency_code'] ?? 'USD' }}
</div>
@endsection
