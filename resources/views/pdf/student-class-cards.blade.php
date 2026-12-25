@extends('pdf.layout')

@section('content')
<div class="grid-2">
    @foreach($enrollments as $enr)
        <div class="card">
            <div style="font-weight:700;font-size:14px;color:{{ $primaryColor }};">
                {{ trim(($enr->student?->first_name ?? '').' '.($enr->student?->father_full_name ?? '')) }}
            </div>
            <div class="meta">{{ $locale === 'ar' ? 'رقم الطالب:' : 'Student No:' }} {{ $enr->student?->student_number }}</div>
            <div style="margin-top:6px;">
                <div><strong>{{ $locale === 'ar' ? 'الصف:' : 'Grade:' }}</strong> {{ $locale === 'ar' ? $enr->gradeLevel?->name_ar : $enr->gradeLevel?->name_en }}</div>
                <div><strong>{{ $locale === 'ar' ? 'الفصل:' : 'Class:' }}</strong> {{ $locale === 'ar' ? $enr->schoolClass?->name_ar : $enr->schoolClass?->name_en }}</div>
                <div><strong>{{ $locale === 'ar' ? 'العام الدراسي:' : 'Academic Year:' }}</strong> {{ $locale === 'ar' ? $enr->academicYear?->name_ar : $enr->academicYear?->name_en }}</div>
            </div>
        </div>
    @endforeach
</div>
@endsection
