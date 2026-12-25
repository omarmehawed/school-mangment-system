@extends('pdf.layout')

@section('content')
<div class="box">
    <div class="grid-2">
        <div><strong>{{ $locale === 'ar' ? 'رقم الاستدعاء:' : 'Summons Number:' }}</strong> {{ $summons->summons_number }}</div>
        <div><strong>{{ $locale === 'ar' ? 'التاريخ:' : 'Scheduled Date:' }}</strong> {{ $summons->scheduled_date?->toDateString() }}</div>
        <div><strong>{{ $locale === 'ar' ? 'الطالب:' : 'Student:' }}</strong> {{ trim(($summons->student?->first_name ?? '').' '.($summons->student?->father_full_name ?? '')) }}</div>
        <div><strong>{{ $locale === 'ar' ? 'رقم الطالب:' : 'Student Number:' }}</strong> {{ $summons->student?->student_number }}</div>
    </div>
</div>
<div class="box">
    <strong>{{ $locale === 'ar' ? 'سبب الاستدعاء:' : 'Summons Reason:' }}</strong>
    <p>{{ $summons->summons_reason }}</p>
    @if($summons->location)
        <p><strong>{{ $locale === 'ar' ? 'المكان:' : 'Location:' }}</strong> {{ $summons->location }}</p>
    @endif
</div>
@endsection
