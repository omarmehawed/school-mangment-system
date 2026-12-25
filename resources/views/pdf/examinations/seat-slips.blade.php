@extends('pdf.layout')

@section('content')
    <div class="grid-2">
        @forelse ($allocations as $alloc)
            <div class="card">
                <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 4px;">
                    {{ $exam->title }} ({{ $exam->code }})
                </div>
                <div style="margin-bottom: 3px;">
                    <strong>{{ $locale === 'ar' ? 'الطالب:' : 'Student:' }}</strong>
                    @if ($locale === 'ar')
                        {{ trim(($alloc->student?->first_name_ar ?? '').' '.($alloc->student?->last_name_ar ?? '')) ?: trim(($alloc->student?->first_name_en ?? '').' '.($alloc->student?->last_name_en ?? '')) }}
                    @else
                        {{ trim(($alloc->student?->first_name_en ?? '').' '.($alloc->student?->last_name_en ?? '')) }}
                    @endif
                </div>
                <div style="margin-bottom: 3px;">
                    <strong>{{ $locale === 'ar' ? 'رقم الطالب:' : 'Student #:' }}</strong> {{ $alloc->student?->student_number ?? '-' }}
                </div>
                <div style="margin-bottom: 3px;">
                    <strong>{{ $locale === 'ar' ? 'رقم الجلوس:' : 'Seat #:' }}</strong>
                    <span style="font-size: 14px; font-weight: 700;">{{ $alloc->seat_number }}</span>
                </div>
                <div style="margin-bottom: 3px;">
                    <strong>{{ $locale === 'ar' ? 'اللجنة / القاعة:' : 'Committee / Room:' }}</strong>
                    {{ $locale === 'ar' ? ($alloc->committee?->name_ar ?? '') : ($alloc->committee?->name_en ?? '') }}
                    — {{ $alloc->classroom?->name ?? '' }}
                </div>
                <div class="meta">
                    {{ $locale === 'ar' ? 'الموعد:' : 'Schedule:' }}
                    {{ $exam->window_start_at ? $exam->window_start_at->format('Y-m-d H:i') : '-' }}
                    ({{ $exam->duration_minutes }} {{ $locale === 'ar' ? 'دقيقة' : 'min' }})
                </div>
            </div>
        @empty
            <div class="box">{{ $locale === 'ar' ? 'لا توجد بطاقات جلوس للطباعة' : 'No seat slips to print.' }}</div>
        @endforelse
    </div>
@endsection
