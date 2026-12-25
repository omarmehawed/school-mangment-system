@extends('pdf.layout')

@section('content')
    <div class="box">
        <div><strong>{{ $locale === 'ar' ? 'كشف الدرجات الرسمي' : 'Official Academic Transcript' }}</strong></div>
        <div class="meta">
            {{ $locale === 'ar' ? ($snapshot['student_name_ar'] ?? $snapshot['student_name_en'] ?? '') : ($snapshot['student_name_en'] ?? '') }}
            ({{ $snapshot['student_code'] ?? '' }}) — {{ $snapshot['academic_year'] ?? '' }}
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
                </tr>
            @endforeach
        </tbody>
    </table>

    @if(!empty($verifyUrl))
        <div class="meta" style="margin-top: 16px;">
            {{ $locale === 'ar' ? 'رابط التحقق:' : 'Verification URL:' }} {{ $verifyUrl }}
        </div>
    @endif
@endsection
