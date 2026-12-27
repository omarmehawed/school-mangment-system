@extends('pdf.layout')

@section('content')
@php
    $isAr = ($locale ?? 'ar') === 'ar';
    $decisionLabel = match ($response->decision) {
        'approved' => $isAr ? 'موافق' : 'Approved',
        'declined' => $isAr ? 'غير موافق' : 'Declined',
        'acknowledged' => $isAr ? 'تم العلم والتوقيع' : 'Acknowledged & Signed',
        default => $isAr ? 'قيد الانتظار' : 'Pending',
    };
@endphp

<div class="box">
    <div class="grid-2">
        <div>
            <strong>{{ $isAr ? 'عنوان الإقرار:' : 'Consent Form:' }}</strong>
            {{ $isAr ? ($form->title_ar ?? $form->title_en) : ($form->title_en ?? $form->title_ar) }}<br>
            <strong>{{ $isAr ? 'اسم الطالب:' : 'Student:' }}</strong>
            {{ $student ? $student->fullName($isAr ? 'ar' : 'en') : '-' }}<br>
            <strong>{{ $isAr ? 'الصف الدراسي:' : 'Grade:' }}</strong>
            {{ $grade ? ($isAr ? $grade->name_ar : $grade->name_en) : '-' }}
        </div>
        <div>
            <strong>{{ $isAr ? 'اسم ولي الأمر / الموقّع:' : 'Guardian / Signer:' }}</strong>
            {{ $guardian ? $guardian->fullName($isAr ? 'ar' : 'en') : ($response->signer?->name ?? '-') }}<br>
            <strong>{{ $isAr ? 'القرار:' : 'Decision:' }}</strong>
            <span style="font-weight: 800; color: #047857;">{{ $decisionLabel }}</span><br>
            <strong>{{ $isAr ? 'تاريخ ووقت التوقيع:' : 'Signed At:' }}</strong>
            <span dir="ltr">{{ $response->signed_at?->format('Y-m-d H:i:s') ?? '-' }}</span>
        </div>
    </div>
</div>

<div class="box" style="margin-top: 14px; line-height: 1.8;">
    <h3 style="margin-top: 0;">{{ $isAr ? 'نص وشروط الإقرار' : 'Consent Terms & Declaration' }}</h3>
    <div style="white-space: pre-line;">{{ $isAr ? ($form->body_ar ?? $form->body_en) : ($form->body_en ?? $form->body_ar) }}</div>
    @if(!empty($response->notes))
        <div style="margin-top: 10px; padding-top: 8px; border-top: 1px dashed #cbd5e1;">
            <strong>{{ $isAr ? 'ملاحظات ولي الأمر:' : 'Guardian Notes:' }}</strong> {{ $response->notes }}
        </div>
    @endif
</div>

<div class="box" style="margin-top: 16px;">
    <div class="grid-2" style="align-items: center;">
        <div>
            <strong>{{ $isAr ? 'التوقيع الإلكتروني المعتمد:' : 'Authorized Digital Signature:' }}</strong>
            <div style="margin-top: 8px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px; background: #fff; text-align: center; min-height: 90px;">
                @if(!empty($signatureDataUri))
                    <img src="{{ $signatureDataUri }}" alt="Signature" style="max-height: 85px; max-width: 100%;" />
                @else
                    <span style="color: #94a3b8;">{{ $isAr ? 'لا يوجد توقيع' : 'No signature' }}</span>
                @endif
            </div>
        </div>
        <div style="text-align: center;">
            <div style="display: inline-block; padding: 6px; border: 1px solid #e2e8f0; border-radius: 6px; background: #fff;">
                {!! $qrSvg !!}
            </div>
            <div style="margin-top: 6px; font-family: monospace; font-size: 11px; font-weight: 700;">
                {{ $response->verification_code }}
            </div>
            <div style="font-size: 10px; color: #64748b;">
                {{ $isAr ? 'رمز التحقق الرقمي الرسمي' : 'Official Digital Verification Code' }}
            </div>
        </div>
    </div>
</div>
@endsection
