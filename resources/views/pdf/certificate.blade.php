@extends('pdf.layout')

@section('content')
<div class="box">
    <div class="grid-2">
        <div><strong>{{ $locale === 'ar' ? 'رقم الشهادة:' : 'Certificate Number:' }}</strong> {{ $certificate->certificate_number }}</div>
        <div><strong>{{ $locale === 'ar' ? 'تاريخ الإصدار:' : 'Issued At:' }}</strong> {{ $certificate->issued_at?->toDateString() }}</div>
        <div><strong>{{ $locale === 'ar' ? 'الطالب:' : 'Student:' }}</strong> {{ trim(($certificate->student?->first_name ?? '').' '.($certificate->student?->father_full_name ?? '')) }}</div>
        <div><strong>{{ $locale === 'ar' ? 'رقم الطالب:' : 'Student Number:' }}</strong> {{ $certificate->student?->student_number }}</div>
    </div>
</div>
<div class="box">
    <p>{{ $certificate->purpose ?? ($locale === 'ar' ? 'تشهد إدارة المدرسة بأن الطالب المذكور مقيد لدينا.' : 'This certifies that the above-named student is duly enrolled at this school.') }}</p>
</div>
@endsection
