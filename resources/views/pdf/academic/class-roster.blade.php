@extends('pdf.layout')

@section('content')
@php
    $isAr = ($locale ?? 'ar') === 'ar';
    $room = $schoolClass->classroom;
@endphp

<div class="box" style="margin-bottom: 14px;">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'الصف / الفصل:' : 'Grade / Class:' }}</strong>
            {{ $isAr ? ($schoolClass->gradeLevel?->name_ar.' — '.$schoolClass->name_ar) : ($schoolClass->gradeLevel?->name_en.' — '.$schoolClass->name_en) }}<br>
            <strong>{{ $isAr ? 'العام الدراسي:' : 'Academic Year:' }}</strong>
            {{ $isAr ? $schoolClass->academicYear?->name_ar : $schoolClass->academicYear?->name_en }}
        </div>
        <div style="text-align: end;">
            <strong>{{ $isAr ? 'القاعة الدراسية:' : 'Classroom:' }}</strong>
            {{ $room ? trim(($room->building ? $room->building.' · ' : '').($room->floor ? $room->floor.' · ' : '').($room->room_number ?? $room->code)) : '—' }}<br>
            <strong>{{ $isAr ? 'عدد الطلاب:' : 'Students Count:' }}</strong>
            <span dir="ltr">{{ count($rows ?? []) }} / {{ $schoolClass->capacity }}</span>
        </div>
    </div>
</div>

<table>
    <thead>
        <tr>
            @foreach($headers as $h)
                <th>{{ $h }}</th>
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
                <td colspan="{{ count($headers) }}" style="text-align: center; padding: 16px; color: #64748b;">
                    {{ $isAr ? 'لا يوجد طلاب مسجلون في هذا الفصل.' : 'No students enrolled in this class.' }}
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection
