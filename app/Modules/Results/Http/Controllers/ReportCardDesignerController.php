<?php

declare(strict_types=1);

namespace App\Modules\Results\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Results\Models\ReportCardTemplate;
use App\Modules\Results\Services\ReportCardPdfService;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

final class ReportCardDesignerController extends Controller
{
    public function __construct(
        private readonly ReportCardPdfService $reportCardPdfService,
        private readonly ChromiumPdfService $pdfService,
    ) {}

    public function show(ReportCardTemplate $template): Response
    {
        $template->loadMissing('educationalStage');

        return Inertia::render('results/template-designer', [
            'template' => $template,
            'availableBlocks' => [
                ['key' => 'school_header', 'label_en' => 'School Header & Branding', 'label_ar' => 'ترويسة المدرسة والهوية'],
                ['key' => 'student_info', 'label_en' => 'Student Information', 'label_ar' => 'بيانات الطالب'],
                ['key' => 'subjects_table', 'label_en' => 'Subjects & Scores Table', 'label_ar' => 'جدول المواد والدرجات'],
                ['key' => 'summary_box', 'label_en' => 'Term / Annual Summary', 'label_ar' => 'ملخص النتيجة'],
                ['key' => 'signatures', 'label_en' => 'Principal & Registrar Signatures', 'label_ar' => 'توقيعات الإدارة'],
                ['key' => 'verification_qr', 'label_en' => 'Document Verification Code', 'label_ar' => 'رمز التحقق من المستند'],
            ],
        ]);
    }

    public function save(Request $request, ReportCardTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name_en' => ['sometimes', 'string', 'max:150'],
            'name_ar' => ['sometimes', 'string', 'max:150'],
            'layout_config' => ['required', 'array'],
        ]);

        $this->reportCardPdfService->updateTemplateLayout(
            $template,
            $validated['layout_config'],
            isset($validated['name_en']) ? (string) $validated['name_en'] : null,
            isset($validated['name_ar']) ? (string) $validated['name_ar'] : null,
        );

        return back()->with('success', 'Report card template saved.');
    }

    public function preview(ReportCardTemplate $template): HttpResponse
    {
        $view = $this->reportCardPdfService->resolveBladeView($template->document_type);

        $sampleSnapshot = [
            'student_code' => 'STU-PREVIEW-001',
            'student_name_en' => 'Sample Student',
            'student_name_ar' => 'طالب تجريبي',
            'academic_year' => '2026-2027',
            'academic_year_ar' => '2026-2027',
            'academic_term' => 'Term 1',
            'academic_term_ar' => 'الفصل الأول',
            'subjects' => [
                ['subject_name_en' => 'Mathematics', 'subject_name_ar' => 'الرياضيات', 'final_score' => 92.0, 'max_score' => 100.0, 'percentage' => 92.0, 'grade_label' => 'A', 'passed' => true],
                ['subject_name_en' => 'Science', 'subject_name_ar' => 'العلوم', 'final_score' => 88.5, 'max_score' => 100.0, 'percentage' => 88.5, 'grade_label' => 'B+', 'passed' => true],
            ],
            'term_summary' => ['total_score' => 180.5, 'max_score' => 200.0, 'percentage' => 90.25, 'grade_label' => 'A', 'class_rank' => 2, 'passed' => true, 'academic_decision' => 'pass'],
            'annual_summary' => null,
        ];

        return $this->pdfService->downloadView(
            $view,
            [
                'document' => null,
                'snapshot' => $sampleSnapshot,
                'layoutConfig' => $template->layout_config,
                'verifyUrl' => url('/verify/document/preview-token'),
                'title' => $template->name_en,
            ],
            'template-preview.pdf',
            true,
        );
    }
}
