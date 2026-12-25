@extends('pdf.layout')

@section('content')
    <div class="box">
        <div class="grid-2">
            <div><strong>{{ $locale === 'ar' ? 'الامتحان:' : 'Exam:' }}</strong> {{ $exam->title }} ({{ $exam->code }})</div>
            <div><strong>{{ $locale === 'ar' ? 'الموعد:' : 'Date/Time:' }}</strong> {{ $exam->window_start_at ? $exam->window_start_at->format('Y-m-d H:i') : '-' }}</div>
            @if ($committee !== null)
                <div><strong>{{ $locale === 'ar' ? 'اللجنة:' : 'Committee:' }}</strong> {{ $locale === 'ar' ? $committee->name_ar : $committee->name_en }} ({{ $committee->code }})</div>
            @endif
            <div><strong>{{ $locale === 'ar' ? 'إجمالي الطلاب:' : 'Total Students:' }}</strong> {{ count($allocations) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>{{ $locale === 'ar' ? 'رقم الجلوس' : 'Seat #' }}</th>
                <th>{{ $locale === 'ar' ? 'رقم الطالب' : 'Student #' }}</th>
                <th>{{ $locale === 'ar' ? 'اسم الطالب' : 'Student Name' }}</th>
                <th>{{ $locale === 'ar' ? 'اللجنة' : 'Committee' }}</th>
                <th>{{ $locale === 'ar' ? 'القاعة' : 'Classroom' }}</th>
                <th>{{ $locale === 'ar' ? 'التوقيع' : 'Signature' }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($allocations as $idx => $alloc)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $alloc->seat_number }}</strong></td>
                    <td>{{ $alloc->student?->student_number ?? '-' }}</td>
                    <td>
                        @if ($locale === 'ar')
                            {{ trim(($alloc->student?->first_name_ar ?? '').' '.($alloc->student?->last_name_ar ?? '')) ?: trim(($alloc->student?->first_name_en ?? '').' '.($alloc->student?->last_name_en ?? '')) }}
                        @else
                            {{ trim(($alloc->student?->first_name_en ?? '').' '.($alloc->student?->last_name_en ?? '')) }}
                        @endif
                    </td>
                    <td>{{ $locale === 'ar' ? ($alloc->committee?->name_ar ?? '') : ($alloc->committee?->name_en ?? '') }}</td>
                    <td>{{ $alloc->classroom?->name ?? '' }}</td>
                    <td style="width: 90px;"></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">{{ $locale === 'ar' ? 'لا توجد توزيعات مقاعد' : 'No seat allocations found.' }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
