@extends('pdf.layout')

@section('content')
    <div class="card" style="text-align: center; padding: 28px;">
        <h2 style="margin-top: 0;">{{ $title ?? ($locale === 'ar' ? 'شهادة نجاح وتخرج' : 'Academic Certificate') }}</h2>
        <p>{{ $locale === 'ar' ? 'تشهد إدارة المدرسة بأن الطالب:' : 'This is to certify that the student:' }}</p>
        <h3>{{ $locale === 'ar' ? ($snapshot['student_name_ar'] ?? $snapshot['student_name_en'] ?? '') : ($snapshot['student_name_en'] ?? '') }}</h3>
        <p class="meta">{{ $locale === 'ar' ? 'الرقم الأكاديمي:' : 'Student Code:' }} {{ $snapshot['student_code'] ?? '' }}</p>
        <p>
            {{ $locale === 'ar' ? 'قد أتم متطلبات العام الدراسي:' : 'has successfully completed the academic year:' }}
            <strong>{{ $snapshot['academic_year'] ?? '' }}</strong>
        </p>
        @if(!empty($verifyUrl))
            <p class="meta" style="margin-top: 20px;">{{ $verifyUrl }}</p>
        @endif
    </div>
@endsection
