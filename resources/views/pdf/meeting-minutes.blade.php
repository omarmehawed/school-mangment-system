@extends('pdf.layout')

@section('content')
<div class="box">
    <div class="grid-2">
        <div><strong>{{ $locale === 'ar' ? 'الطالب:' : 'Student:' }}</strong> {{ trim(($meeting->student?->first_name ?? '').' '.($meeting->student?->father_full_name ?? '')) }}</div>
        <div><strong>{{ $locale === 'ar' ? 'تاريخ الاجتماع:' : 'Meeting Date:' }}</strong> {{ $meeting->meeting_date?->toDateString() }}</div>
    </div>
</div>
<div class="box">
    <strong>{{ $locale === 'ar' ? 'ملخص المناقشة / المحضر:' : 'Discussion Summary / Minutes:' }}</strong>
    <p>{{ $meeting->discussion_summary ?? ($locale === 'ar' ? 'لا توجد ملاحظات مسجلة' : 'No minutes recorded') }}</p>
    @if($meeting->agreed_actions)
        <strong>{{ $locale === 'ar' ? 'الإجراءات المتفق عليها:' : 'Agreed Actions:' }}</strong>
        <p>{{ $meeting->agreed_actions }}</p>
    @endif
</div>
@endsection
