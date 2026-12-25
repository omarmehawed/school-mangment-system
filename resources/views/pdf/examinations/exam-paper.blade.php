@extends('pdf.layout')

@section('content')
    <div class="box">
        <div class="grid-2">
            <div><strong>{{ $locale === 'ar' ? 'الامتحان:' : 'Exam:' }}</strong> {{ $exam->title }} ({{ $exam->code }})</div>
            <div><strong>{{ $locale === 'ar' ? 'المادة:' : 'Subject:' }}</strong> {{ $locale === 'ar' ? ($exam->subject->name_ar ?? '') : ($exam->subject->name_en ?? '') }}</div>
            <div><strong>{{ $locale === 'ar' ? 'الصف:' : 'Grade:' }}</strong> {{ $locale === 'ar' ? ($exam->gradeLevel->name_ar ?? '') : ($exam->gradeLevel->name_en ?? '') }}</div>
            <div><strong>{{ $locale === 'ar' ? 'المدة:' : 'Duration:' }}</strong> {{ $exam->duration_minutes }} {{ $locale === 'ar' ? 'دقيقة' : 'min' }}</div>
            <div><strong>{{ $locale === 'ar' ? 'الدرجة العظمى:' : 'Max Score:' }}</strong> {{ $exam->max_score }}</div>
            <div><strong>{{ $locale === 'ar' ? 'الإصدار:' : 'Version:' }}</strong> v{{ $version->version_number }}</div>
        </div>
        @if (!empty($exam->instructions))
            <div style="margin-top: 8px; border-top: 1px solid #e5e7eb; padding-top: 6px;">
                <strong>{{ $locale === 'ar' ? 'التعليمات:' : 'Instructions:' }}</strong> {{ $exam->instructions }}
            </div>
        @endif
    </div>

    @php($qCounter = 1)
    @foreach (($snapshot['sections'] ?? []) as $section)
        <div class="card">
            <h3 style="margin: 0 0 6px 0;">{{ $section['title'] ?? '' }}</h3>
            @if (!empty($section['instructions']))
                <p class="meta" style="margin: 0 0 8px 0;">{{ $section['instructions'] }}</p>
            @endif

            @foreach (($section['items'] ?? []) as $item)
                <div style="margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px dashed #e5e7eb;">
                    <div style="display: flex; justify-content: space-between; gap: 8px;">
                        <div><strong>{{ $qCounter++ }}.</strong> {{ $item['text'] ?? '' }}</div>
                        <div class="meta" style="white-space: nowrap;">({{ $item['points'] ?? 0 }} {{ $locale === 'ar' ? 'درجة' : 'pts' }})</div>
                    </div>

                    @if (!empty($item['options']))
                        <ul style="margin: 6px 0 0 18px; padding: 0;">
                            @foreach ($item['options'] as $opt)
                                <li style="margin-bottom: 3px;">{{ $opt['text'] ?? '' }}</li>
                            @endforeach
                        </ul>
                    @elseif (($item['type'] ?? '') === 'essay' || ($item['type'] ?? '') === 'short_answer')
                        <div style="height: 36px; border-bottom: 1px dotted #9ca3af; margin-top: 8px;"></div>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
@endsection
