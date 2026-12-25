<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Services\ExamReportService;
use App\Modules\Examinations\Services\ExamScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ExamReportController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
        private readonly ExamReportService $reportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $reportType = $request->string('report_type')->toString() ?: 'exam_schedule';
        $allowedExamIds = $this->scopeService->accessibleExamIds($user);

        $rows = $this->reportService->paginateReport($reportType, $request->all(), $allowedExamIds, 15);

        return response()->json([
            'report_type' => $reportType,
            'data' => $rows,
        ]);
    }

    public function exportXlsx(Request $request): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        $reportType = $request->string('report_type')->toString() ?: 'exam_schedule';
        $allowedExamIds = $this->scopeService->accessibleExamIds($user);

        return $this->reportService->exportXlsx($reportType, $request->all(), $allowedExamIds);
    }

    public function exportPdf(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $reportType = $request->string('report_type')->toString() ?: 'exam_schedule';
        $allowedExamIds = $this->scopeService->accessibleExamIds($user);

        return $this->reportService->exportPdf($reportType, $request->all(), $allowedExamIds);
    }
}
