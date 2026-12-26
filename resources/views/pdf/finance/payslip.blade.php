@extends('pdf.layout')

@section('content')
@php
    $isAr = ($locale ?? 'en') === 'ar';
    $run = $item->run;
    $staff = $item->staffProfile;
    $currency = $run->currency_code ?? 'EGP';
    $verifyHash = strtoupper(substr(hash('sha256', "PAYSLIP-{$item->id}-{$item->net_salary}-{$run?->year}-{$run?->month}"), 0, 14));
@endphp

<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'الموظف / المعلم:' : 'Staff / Teacher:' }}</strong> {{ $staffName }}<br>
            <strong>{{ $isAr ? 'الرقم الوظيفي:' : 'Employee #:' }}</strong> <span dir="ltr">{{ $staff?->employee_number ?? '-' }}</span><br>
            <strong>{{ $isAr ? 'المسمى الوظيفي:' : 'Job Title:' }}</strong> {{ $isAr ? ($staff?->job_title_ar ?? $staff?->job_title_en ?? '-') : ($staff?->job_title_en ?? $staff?->job_title_ar ?? '-') }}
        </div>
        <div>
            <strong>{{ $isAr ? 'كشف المرتبات:' : 'Payroll Period:' }}</strong> {{ $run?->title ?? '-' }}<br>
            <strong>{{ $isAr ? 'حالة الصرف:' : 'Payment Status:' }}</strong>
            <span class="badge">{{ $item->payment_status === 'paid' ? ($isAr ? 'تم الصرف' : 'PAID') : ($isAr ? 'قيد الانتظار' : 'PENDING') }}</span><br>
            <strong>{{ $isAr ? 'طريقة الصرف:' : 'Payment Method:' }}</strong> {{ strtoupper((string) $item->payment_method) }}
            @if ($item->payment_reference)
                (<span dir="ltr">{{ $item->payment_reference }}</span>)
            @endif
        </div>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>{{ $isAr ? 'البند' : 'Component' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'الاستحقاقات' : 'Earnings' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'الاستقطاعات' : 'Deductions' }}</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $isAr ? 'الراتب الأساسي' : 'Base Salary' }}</td>
            <td style="text-align: end;" dir="ltr">{{ $item->base_salary }} {{ $currency }}</td>
            <td style="text-align: end;">—</td>
        </tr>
        <tr>
            <td>{{ $isAr ? 'البدلات (سكن / انتقال / أخرى)' : 'Allowances (Housing / Transport / Other)' }}</td>
            <td style="text-align: end;" dir="ltr">{{ $item->allowances_total }} {{ $currency }}</td>
            <td style="text-align: end;">—</td>
        </tr>
        <tr>
            <td>{{ $isAr ? 'مكافآت وإضافي' : 'Bonuses & Overtime' }}</td>
            <td style="text-align: end;" dir="ltr">{{ $item->bonuses }} {{ $currency }}</td>
            <td style="text-align: end;">—</td>
        </tr>
        <tr>
            <td>{{ $isAr ? 'التأمينات والضرائب' : 'Social Insurance & Tax' }}</td>
            <td style="text-align: end;">—</td>
            <td style="text-align: end; color: #b91c1c;" dir="ltr">-{{ $item->deductions_total }} {{ $currency }}</td>
        </tr>
        <tr>
            <td>{{ $isAr ? 'خصومات / غياب' : 'Absence & Other Deductions' }}</td>
            <td style="text-align: end;">—</td>
            <td style="text-align: end; color: #b91c1c;" dir="ltr">-{{ $item->absence_deduction }} {{ $currency }}</td>
        </tr>
    </tbody>
</table>

<div class="card" style="margin-top: 12px;">
    <div class="grid-2">
        <div>
            <div style="font-size: 11px; color: #475569;">{{ $isAr ? 'صافي الراتب المستحق' : 'Net Salary Payable' }}</div>
            <div style="font-size: 22px; font-weight: 800; color: #0f172a;" dir="ltr">{{ $item->net_salary }} {{ $currency }}</div>
        </div>
        <div style="text-align: end; font-size: 11px; color: #475569;">
            @if ($item->paid_at)
                <strong>{{ $isAr ? 'تاريخ الصرف:' : 'Paid At:' }}</strong> <span dir="ltr">{{ $item->paid_at->format('Y-m-d H:i') }}</span><br>
            @endif
            @if ($item->payer)
                <strong>{{ $isAr ? 'تم الصرف بواسطة:' : 'Disbursed By:' }}</strong> {{ $item->payer->name }}
            @endif
        </div>
    </div>
</div>

<div class="qr-row">
    <div style="font-size: 11px; color: #334155;">
        <strong>{{ $isAr ? 'رمز التحقق:' : 'Verification Code:' }}</strong> <span style="font-family: monospace;" dir="ltr">{{ $verifyHash }}</span>
    </div>
    <svg width="48" height="48" viewBox="0 0 28 28" xmlns="http://www.w3.org/2000/svg">
        <rect width="28" height="28" fill="#ffffff" stroke="#0f172a" stroke-width="1"/>
        <rect x="2" y="2" width="7" height="7" fill="#0f172a"/><rect x="4" y="4" width="3" height="3" fill="#ffffff"/>
        <rect x="19" y="2" width="7" height="7" fill="#0f172a"/><rect x="21" y="4" width="3" height="3" fill="#ffffff"/>
        <rect x="2" y="19" width="7" height="7" fill="#0f172a"/><rect x="4" y="21" width="3" height="3" fill="#ffffff"/>
        <rect x="12" y="12" width="5" height="5" fill="#0f172a"/>
    </svg>
</div>
@endsection
