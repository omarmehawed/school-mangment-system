@extends('pdf.layout')

@section('content')
    <div class="box grid-2">
        <div>
            <strong>{{ $locale === 'ar' ? 'اسم الطالب:' : 'Student:' }}</strong>
            {{ $locale === 'ar' ? ($snapshot['student_name_ar'] ?? $snapshot['student_name_en'] ?? '') : ($snapshot['student_name_en'] ?? '') }}
            <div class="meta">{{ $locale === 'ar' ? 'الرقم الأكاديمي:' : 'Student Code:' }} {{ $snapshot['student_code'] ?? '' }}</div>
        </div>
        <div>
            <strong>{{ $locale === 'ar' ? 'العام الدراسي:' : 'Academic Year:' }}</strong>
            {{ $locale === 'ar' ? ($snapshot['academic_year_ar'] ?? $snapshot['academic_year'] ?? '') : ($snapshot['academic_year'] ?? '') }}
            @if(!empty($snapshot['academic_term']))
                <div class="meta">{{ $locale === 'ar' ? ($snapshot['academic_term_ar'] ?? $snapshot['academic_term']) : $snapshot['academic_term'] }}</div>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ $locale === 'ar' ? 'المادة' : 'Subject' }}</th>
                <th>{{ $locale === 'ar' ? 'الدرجة' : 'Score' }}</th>
                <th>{{ $locale === 'ar' ? 'العظمى' : 'Max' }}</th>
                <th>{{ $locale === 'ar' ? 'النسبة %' : 'Percentage' }}</th>
                <th>{{ $locale === 'ar' ? 'التقدير' : 'Grade' }}</th>
                <th>{{ $locale === 'ar' ? 'الحالة' : 'Status' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach(($snapshot['subjects'] ?? []) as $subject)
                <tr>
                    <td>{{ $locale === 'ar' ? ($subject['subject_name_ar'] ?? $subject['subject_name_en']) : $subject['subject_name_en'] }}</td>
                    <td>{{ number_format((float) ($subject['final_score'] ?? 0), 2) }}</td>
                    <td>{{ number_format((float) ($subject['max_score'] ?? 0), 2) }}</td>
                    <td>{{ number_format((float) ($subject['percentage'] ?? 0), 2) }}%</td>
                    <td>{{ $subject['grade_label'] ?? '-' }}</td>
                    <td>{{ !empty($subject['passed']) ? ($locale === 'ar' ? 'ناجح' : 'Pass') : ($locale === 'ar' ? 'راسب' : 'Fail') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @php($summary = $snapshot['annual_summary'] ?? $snapshot['term_summary'] ?? null)
    @if($summary !== null)
        <div class="box" style="margin-top: 14px;">
            <strong>{{ $locale === 'ar' ? 'الملخص النهائي:' : 'Overall Summary:' }}</strong>
            {{ number_format((float) ($summary['total_score'] ?? 0), 2) }} / {{ number_format((float) ($summary['max_score'] ?? 0), 2) }}
            ({{ number_format((float) ($summary['percentage'] ?? 0), 2) }}%)
            @if(!empty($summary['grade_label']))
                — {{ $summary['grade_label'] }}
            @endif
            @if(!empty($summary['class_rank']))
                — {{ $locale === 'ar' ? 'الترتيب:' : 'Rank:' }} #{{ $summary['class_rank'] }}
            @endif
        </div>
    @endif

    @if(!empty($verifyUrl))
        <div class="meta" style="margin-top: 16px;">
            {{ $locale === 'ar' ? 'رابط التحقق:' : 'Verification URL:' }} {{ $verifyUrl }}
        </div>
    @endif
@endsection
