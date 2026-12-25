<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Examinations\Enums\ExamIncidentStatus;
use App\Modules\Examinations\Models\Exam;
use App\Modules\Examinations\Models\ExamIncident;
use App\Modules\Examinations\Services\ExamScopeService;
use App\Modules\StudentAffairs\Enums\IncidentStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\StudentAffairs\Models\BehavioralIncidentCategory;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExamIncidentController extends Controller
{
    public function __construct(
        private readonly ExamScopeService $scopeService,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'exam_committee_id' => ['nullable', 'integer', 'exists:exam_committees,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'incident_type' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:3000'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $exam = Exam::query()->findOrFail((int) $validated['exam_id']);
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            /** @var UploadedFile $file */
            $file = $request->file('evidence');
            $stored = $file->store("examinations/incidents/{$exam->id}", 'local');
            $evidencePath = is_string($stored) ? $stored : null;
        }

        ExamIncident::query()->create([
            'exam_id' => $exam->id,
            'exam_committee_id' => $validated['exam_committee_id'] ?? null,
            'student_id' => $validated['student_id'] ?? null,
            'incident_type' => $validated['incident_type'],
            'description' => $validated['description'],
            'evidence_path' => $evidencePath,
            'status' => ExamIncidentStatus::Open,
            'reported_by' => $user->id,
        ]);

        return back()->with('success', 'Exam incident recorded.');
    }

    public function resolve(Request $request, ExamIncident $incident): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $incident->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ExamIncidentStatus::class)],
            'resolution_note' => ['nullable', 'string', 'max:3000'],
        ]);

        $incident->update([
            'status' => ExamIncidentStatus::from((string) $validated['status']),
            'resolution_note' => $validated['resolution_note'] ?? $incident->resolution_note,
        ]);

        return back()->with('success', 'Exam incident updated.');
    }

    /**
     * Explicit manual "Escalate to Student Affairs" action creating a Phase 09 BehavioralIncident.
     */
    public function escalateToStudentAffairs(Request $request, ExamIncident $incident): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $incident->loadMissing('committee');
        $exam = $incident->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);

        if ($incident->escalated_behavior_incident_id !== null) {
            return back()->with('success', 'Incident is already escalated to Student Affairs.');
        }

        $validated = $request->validate([
            'severity' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($incident, $exam, $user, $validated): void {
            $category = BehavioralIncidentCategory::query()
                ->where('code', 'exam_misconduct')
                ->orWhere('code', 'academic_integrity')
                ->first();

            if ($category === null) {
                $category = BehavioralIncidentCategory::query()->firstOrCreate(
                    ['code' => 'exam_misconduct'],
                    [
                        'name_en' => 'Examination Misconduct',
                        'name_ar' => 'مخالفة امتحانية',
                        'description' => 'Incidents escalated from the Examinations module.',
                        'status' => 'active',
                    ],
                );
            }

            $committeeName = $incident->committee->name_en ?? 'Exam Hall';
            $incidentDate = $exam->window_start_at ?? Carbon::now();

            $behaviorIncident = BehavioralIncident::query()->create([
                'incident_number' => 'BI-EXM-'.strtoupper(Str::random(6)),
                'incident_category_id' => $category->id,
                'incident_type_text' => $incident->incident_type,
                'incident_date' => $incidentDate->toDateString(),
                'incident_time' => $incidentDate->format('H:i'),
                'location' => "{$committeeName} ({$exam->code})",
                'description' => trim($incident->description."\n\n".(string) ($validated['notes'] ?? '')),
                'reported_by' => $user->id,
                'reported_at' => Carbon::now(),
                'severity' => (string) ($validated['severity'] ?? 'medium'),
                'status' => IncidentStatus::Reported,
                'is_restricted' => false,
            ]);

            if ($incident->student_id !== null) {
                $enrollmentId = StudentEnrollment::query()
                    ->where('student_id', $incident->student_id)
                    ->where('academic_year_id', $exam->academic_year_id)
                    ->value('id');

                $behaviorIncident->students()->attach($incident->student_id, [
                    'student_enrollment_id' => $enrollmentId !== null ? (int) $enrollmentId : null,
                    'involvement_type' => 'subject',
                    'student_specific_notes' => "Escalated from Exam Incident #{$incident->id} ({$exam->code})",
                    'review_status' => 'pending',
                ]);
            }

            $incident->update([
                'escalated_behavior_incident_id' => $behaviorIncident->id,
                'status' => ExamIncidentStatus::UnderReview,
            ]);
        });

        return back()->with('success', 'Incident escalated to Student Affairs.');
    }

    public function downloadEvidence(Request $request, ExamIncident $incident): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exam = $incident->exam()->firstOrFail();
        abort_unless($this->scopeService->canAccessExam($user, $exam), 403);
        abort_if($incident->evidence_path === null || ! Storage::disk('local')->exists($incident->evidence_path), 404);

        return Storage::disk('local')->download($incident->evidence_path);
    }
}
