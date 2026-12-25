<?php

declare(strict_types=1);

namespace App\Modules\Results\Services;

use App\Modules\Results\Models\AnnualResult;
use App\Modules\Results\Models\IssuedAcademicDocument;
use App\Modules\Results\Models\PromotionRunItem;
use App\Modules\Results\Models\SubjectResult;
use App\Modules\Results\Models\TermResult;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;

/**
 * Returns per-year class, results, decisions, promotion/retention, and issued documents
 * for a student (reused by Student Profile Academic History tab and Stage 15 portals).
 */
final class AcademicHistoryService
{
    /**
     * @return array{
     *     student_id: int,
     *     student_code: string,
     *     student_name_en: string,
     *     student_name_ar: string,
     *     years: list<array<string, mixed>>
     * }
     */
    public function forStudent(Student $student): array
    {
        $enrollments = StudentEnrollment::query()
            ->with(['academicYear', 'gradeLevel', 'schoolClass'])
            ->where('student_id', $student->id)
            ->orderByDesc('academic_year_id')
            ->get();

        $years = [];
        foreach ($enrollments as $enrollment) {
            $yearId = $enrollment->academic_year_id;

            $annual = AnnualResult::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $yearId)
                ->where('is_current', true)
                ->first();

            $termResults = TermResult::query()
                ->with('academicTerm')
                ->where('student_id', $student->id)
                ->where('academic_year_id', $yearId)
                ->where('is_current', true)
                ->orderBy('academic_term_id')
                ->get();

            $subjectResults = SubjectResult::query()
                ->with(['subject', 'academicTerm'])
                ->where('student_id', $student->id)
                ->where('academic_year_id', $yearId)
                ->where('is_current', true)
                ->orderBy('subject_id')
                ->get();

            $promotion = PromotionRunItem::query()
                ->with(['fromGradeLevel', 'toGradeLevel'])
                ->where('student_id', $student->id)
                ->where('from_enrollment_id', $enrollment->id)
                ->latest('id')
                ->first();

            $documents = IssuedAcademicDocument::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $yearId)
                ->orderByDesc('issued_at')
                ->get();

            $years[] = [
                'academic_year_id' => $yearId,
                'academic_year_en' => $enrollment->academicYear->name_en,
                'academic_year_ar' => $enrollment->academicYear->name_ar,
                'grade_level_en' => $enrollment->gradeLevel->name_en,
                'grade_level_ar' => $enrollment->gradeLevel->name_ar,
                'class_name_en' => $enrollment->schoolClass?->name_en,
                'class_name_ar' => $enrollment->schoolClass?->name_ar,
                'enrollment_status' => $enrollment->enrollment_status->value,
                'annual_result' => $annual !== null ? [
                    'id' => $annual->id,
                    'percentage' => (float) $annual->percentage,
                    'grade_label' => $annual->grade_label,
                    'passed' => $annual->passed,
                    'academic_decision' => $annual->academic_decision,
                    'class_rank' => $annual->class_rank,
                    'status' => $annual->status->value,
                ] : null,
                'term_results' => $termResults->map(static fn (TermResult $t): array => [
                    'id' => $t->id,
                    'term_name_en' => $t->academicTerm->name_en,
                    'term_name_ar' => $t->academicTerm->name_ar,
                    'percentage' => (float) $t->percentage,
                    'grade_label' => $t->grade_label,
                    'passed' => $t->passed,
                    'status' => $t->status->value,
                ])->values()->all(),
                'subject_results' => $subjectResults->map(static fn (SubjectResult $s): array => [
                    'id' => $s->id,
                    'subject_name_en' => $s->subject->name_en,
                    'subject_name_ar' => $s->subject->name_ar,
                    'final_score' => (float) $s->final_score,
                    'max_score' => (float) $s->max_score,
                    'percentage' => (float) $s->percentage,
                    'grade_label' => $s->grade_label,
                    'passed' => $s->passed,
                    'status' => $s->status->value,
                ])->values()->all(),
                'promotion' => $promotion !== null ? [
                    'decision' => $promotion->decision->value,
                    'is_override' => $promotion->is_override,
                    'to_grade_level_en' => $promotion->toGradeLevel?->name_en,
                    'to_grade_level_ar' => $promotion->toGradeLevel?->name_ar,
                ] : null,
                'documents' => $documents->map(static fn (IssuedAcademicDocument $d): array => [
                    'id' => $d->id,
                    'document_number' => $d->document_number,
                    'document_type' => $d->document_type->value,
                    'status' => $d->status->value,
                    'issued_at' => $d->issued_at->toIso8601String(),
                ])->values()->all(),
            ];
        }

        return [
            'student_id' => $student->id,
            'student_code' => $student->student_number ?? '',
            'student_name_en' => trim(($student->first_name_en ?? '').' '.($student->last_name_en ?? '')),
            'student_name_ar' => trim(($student->first_name_ar ?? '').' '.($student->last_name_ar ?? '')),
            'years' => $years,
        ];
    }
}
