@extends('pdf.layout')

@section('content')
@php
    $isAr = ($locale ?? 'en') === 'ar';
    $currency = $run->currency_code ?? 'EGP';
@endphp

<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'كشف المرتبات:' : 'Payroll Run:' }}</strong> {{ $run->title }}<br>
            <strong>{{ $isAr ? 'الحالة:' : 'Status:' }}</strong> <span class="badge">{{ strtoupper($run->status) }}</span>
        </div>
        <div>
            <strong>{{ $isAr ? 'إجمالي صافي المرتبات:' : 'Total Net Payroll:' }}</strong>
            <span dir="ltr" style="font-size: 16px; font-weight: 800;">{{ $run->total_net }} {{ $currency }}</span><br>
            <strong>{{ $isAr ? 'عدد الموظفين:' : 'Staff Count:' }}</strong> {{ $run->items->count() }}
        </div>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>{{ $isAr ? 'الموظف / المعلم' : 'Staff / Teacher' }}</th>
            <th>{{ $isAr ? 'الفئة' : 'Role' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'الأساسي' : 'Base' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'بدلات ومكافآت' : 'Allow. & Bonus' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'خصومات' : 'Deductions' }}</th>
            <th style="text-align: end;">{{ $isAr ? 'الصافي' : 'Net Salary' }}</th>
            <th>{{ $isAr ? 'الحالة' : 'Status' }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($run->items as $item)
            <tr>
                <td>{{ \App\Modules\Finance\Services\PayrollService::staffDisplayName($item->staffProfile, $isAr) }}</td>
                <td>{{ $item->role_type }}</td>
                <td style="text-align: end;" dir="ltr">{{ $item->base_salary }}</td>
                <td style="text-align: end;" dir="ltr">{{ \App\Modules\Finance\Support\MoneyMath::add((string) $item->allowances_total, (string) $item->bonuses) }}</td>
                <td style="text-align: end;" dir="ltr">{{ \App\Modules\Finance\Support\MoneyMath::add((string) $item->deductions_total, (string) $item->absence_deduction) }}</td>
                <td style="text-align: end; font-weight: 700;" dir="ltr">{{ $item->net_salary }} {{ $currency }}</td>
                <td>{{ strtoupper($item->payment_status) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endsection
