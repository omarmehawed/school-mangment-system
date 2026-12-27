@extends('pdf.layout')

@section('content')
@php
    $isAr = ($locale ?? 'ar') === 'ar';
@endphp

<div class="box" style="margin-bottom: 14px;">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'المحافظة / الإدارة التعليمية:' : 'Governorate / Directorate:' }}</strong>
            {{ $isAr ? 'وزارة التربية والتعليم — إدارة التعليم الخاص' : 'Ministry of Education — Educational Directorate' }}<br>
            <strong>{{ $isAr ? 'العام الدراسي:' : 'Academic Year:' }}</strong>
            {{ $academicYearName ?? '—' }}
        </div>
        <div style="text-align: end;">
            <strong>{{ $isAr ? 'تاريخ الطباعة:' : 'Printed On:' }}</strong>
            <span dir="ltr">{{ now()->format('Y-m-d H:i') }}</span><br>
            <strong>{{ $isAr ? 'عدد السجلات:' : 'Total Records:' }}</strong>
            <span dir="ltr">{{ count($rows ?? []) }}</span>
        </div>
    </div>
</div>

<table>
    <thead>
        <tr>
            @foreach($headers as $header)
                <th>{{ $header }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
            <tr>
                @foreach($row as $cell)
                    <td>{{ $cell }}</td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td colspan="{{ max(1, count($headers)) }}" style="text-align: center; padding: 18px; color: #64748b;">
                    {{ $isAr ? 'لا توجد بيانات متاحة لهذا التقرير.' : 'No records available for this report.' }}
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div style="margin-top: 28px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; text-align: center; font-size: 11px;">
    <div style="border-top: 1px solid #94a3b8; padding-top: 8px;">
        <strong>{{ $isAr ? 'شؤون الطلبة' : 'Student Affairs' }}</strong>
    </div>
    <div style="border-top: 1px solid #94a3b8; padding-top: 8px;">
        <strong>{{ $isAr ? 'وكيل المدرسة' : 'Vice Principal' }}</strong>
    </div>
    <div style="border-top: 1px solid #94a3b8; padding-top: 8px;">
        <strong>{{ $isAr ? 'مدير المدرسة' : 'School Principal' }}</strong>
    </div>
    <div style="border-top: 1px solid #94a3b8; padding-top: 8px;">
        <strong>{{ $isAr ? 'ختم المدرسة' : 'School Stamp' }}</strong>
    </div>
</div>
@endsection
