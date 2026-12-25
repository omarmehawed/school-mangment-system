@extends('pdf.layout')

@section('content')
    @foreach($documents as $idx => $doc)
        @php($snapshot = $doc->data_snapshot ?? [])
        <div style="{{ $idx > 0 ? 'page-break-before: always;' : '' }}">
            <div class="box grid-2">
                <div>
                    <strong>{{ $locale === 'ar' ? 'اسم الطالب:' : 'Student:' }}</strong>
                    {{ $locale === 'ar' ? ($snapshot['student_name_ar'] ?? $snapshot['student_name_en'] ?? '') : ($snapshot['student_name_en'] ?? '') }}
                    <div class="meta">{{ $snapshot['student_code'] ?? '' }}</div>
                </div>
                <div>
                    <strong>{{ $doc->document_number }}</strong>
                    <div class="meta">{{ $snapshot['academic_year'] ?? '' }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ $locale === 'ar' ? 'المادة' : 'Subject' }}</th>
                        <th>{{ $locale === 'ar' ? 'الدرجة' : 'Score' }}</th>
                        <th>{{ $locale === 'ar' ? 'النسبة %' : 'Percentage' }}</th>
                        <th>{{ $locale === 'ar' ? 'التقدير' : 'Grade' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(($snapshot['subjects'] ?? []) as $subject)
                        <tr>
                            <td>{{ $locale === 'ar' ? ($subject['subject_name_ar'] ?? $subject['subject_name_en']) : $subject['subject_name_en'] }}</td>
                            <td>{{ number_format((float) ($subject['final_score'] ?? 0), 2) }} / {{ number_format((float) ($subject['max_score'] ?? 0), 2) }}</td>
                            <td>{{ number_format((float) ($subject['percentage'] ?? 0), 2) }}%</td>
                            <td>{{ $subject['grade_label'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
@endsection
