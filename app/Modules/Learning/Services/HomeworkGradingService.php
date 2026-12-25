<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\SubmissionStatus;
use App\Modules\Learning\Models\Homework;
use App\Modules\Learning\Models\HomeworkAnswer;
use App\Modules\Learning\Models\HomeworkGradingLog;
use App\Modules\Learning\Models\HomeworkSubmission;
use App\Modules\Learning\Models\HomeworkSubmissionFile;
use App\Modules\Learning\Models\Question;
use App\Modules\SchoolSetup\Models\SchoolLocalizationSetting;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class HomeworkGradingService
{
    public function __construct(
        private readonly LearningNotificationService $notifier,
    ) {}

    /**
     * Submits homework on behalf of an enrolled student, computes is_late in school timezone,
     * saves private files in display_order, and auto-grades objective questions.
     *
     * @param  array{text_answer?: string|null, answers?: list<array{question_id: int, selected_option_id?: int|null, text_answer?: string|null}>}  $payload
     * @param  list<UploadedFile>  $files
     */
    public function submitByStudent(
        Homework $homework,
        Student $student,
        array $payload,
        array $files = [],
    ): HomeworkSubmission {
        if ($homework->status !== HomeworkStatus::Published) {
            throw ValidationException::withMessages([
                'homework' => 'This homework is not open for submissions.',
            ]);
        }

        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('school_class_id', $homework->school_class_id)
            ->where('academic_year_id', $homework->academic_year_id)
            ->where('enrollment_status', 'active')
            ->first();

        if ($enrollment === null) {
            throw ValidationException::withMessages([
                'student' => 'Student is not actively enrolled in the target class for this homework.',
            ]);
        }

        $existingCount = HomeworkSubmission::query()
            ->where('homework_id', $homework->id)
            ->where('student_id', $student->id)
            ->count();

        $maxAttempts = max(1, (int) ($homework->max_attempts ?: 1));
        if ($existingCount >= $maxAttempts) {
            throw ValidationException::withMessages([
                'attempt_number' => 'Maximum number of attempts reached for this homework.',
            ]);
        }

        $timezone = SchoolLocalizationSetting::query()->value('timezone') ?: config('app.timezone', 'UTC');
        $nowSchool = now($timezone);
        $isLate = $homework->due_at !== null && $nowSchool->greaterThan($homework->due_at->copy()->timezone($timezone));

        if ($isLate && ! $homework->allow_late) {
            throw ValidationException::withMessages([
                'due_at' => 'Late submissions are not allowed for this homework.',
            ]);
        }

        return DB::transaction(function () use ($homework, $student, $enrollment, $existingCount, $payload, $files, $isLate): HomeworkSubmission {
            $submission = HomeworkSubmission::query()->create([
                'homework_id' => $homework->id,
                'student_id' => $student->id,
                'student_enrollment_id' => $enrollment->id,
                'attempt_number' => $existingCount + 1,
                'status' => $isLate ? SubmissionStatus::LateSubmitted : SubmissionStatus::Submitted,
                'text_answer' => $payload['text_answer'] ?? null,
                'submitted_at' => now(),
                'is_late' => $isLate,
            ]);

            foreach ($files as $idx => $file) {
                $safeName = Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: 'bin');
                $path = $file->storeAs("private/learning/submissions/{$homework->id}/{$submission->id}", $safeName, 'local');

                HomeworkSubmissionFile::query()->create([
                    'homework_submission_id' => $submission->id,
                    'disk' => 'local',
                    'disk_path' => (string) $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => (int) $file->getSize(),
                    'display_order' => $idx + 1,
                ]);
            }

            // Auto-grade objective questions
            $homework->loadMissing('questions.options');
            $questionMap = $homework->questions->keyBy('id');
            $autoScore = 0.0;
            $hasManualQuestion = false;

            foreach ($payload['answers'] ?? [] as $ans) {
                $qId = (int) $ans['question_id'];
                /** @var Question|null $question */
                $question = $questionMap->get($qId);
                if ($question === null) {
                    continue;
                }

                $points = (float) ($question->pivot->points ?? $question->default_points);
                $selectedOptionId = isset($ans['selected_option_id']) ? (int) $ans['selected_option_id'] : null;
                $textAnswer = isset($ans['text_answer']) ? trim((string) $ans['text_answer']) : null;
                $isCorrect = null;
                $earned = null;

                if (in_array($question->type, [QuestionType::Mcq, QuestionType::TrueFalse], true)) {
                    $correctIds = $question->options->where('is_correct', true)->pluck('id')->all();
                    $isCorrect = $selectedOptionId !== null && in_array($selectedOptionId, $correctIds, true);
                    $earned = $isCorrect ? $points : 0.0;
                    $autoScore += $earned;
                } elseif ($question->type === QuestionType::ShortAnswer && $question->exact_match_answer !== null && trim($question->exact_match_answer) !== '') {
                    $isCorrect = $textAnswer !== null && mb_strtolower($textAnswer) === mb_strtolower(trim($question->exact_match_answer));
                    $earned = $isCorrect ? $points : 0.0;
                    $autoScore += $earned;
                } else {
                    $hasManualQuestion = true;
                }

                HomeworkAnswer::query()->create([
                    'homework_submission_id' => $submission->id,
                    'question_id' => $question->id,
                    'selected_option_id' => $selectedOptionId,
                    'text_answer' => $textAnswer,
                    'is_correct' => $isCorrect,
                    'earned_points' => $earned,
                ]);
            }

            if ($questionMap->isNotEmpty()) {
                $submission->auto_score = number_format($autoScore, 2, '.', '');
                if (! $hasManualQuestion && $homework->submission_type->value === 'objective') {
                    $submission->earned_score = $submission->auto_score;
                    $submission->status = SubmissionStatus::Graded;
                    $submission->graded_at = now();
                }
                $submission->save();
            }

            return $submission->fresh(['files', 'answers']) ?? $submission;
        });
    }

    /**
     * Manual grading / return / resubmission request with append-only grading log.
     */
    public function gradeSubmission(
        HomeworkSubmission $submission,
        User $actor,
        ?float $earnedScore,
        ?string $feedback,
        SubmissionStatus $newStatus,
        bool $release = false,
    ): HomeworkSubmission {
        $homework = $submission->homework;

        if ($earnedScore !== null) {
            if ($earnedScore < 0) {
                throw ValidationException::withMessages(['earned_score' => 'Score cannot be negative.']);
            }
            if ($homework->max_score !== null && $earnedScore > (float) $homework->max_score) {
                throw ValidationException::withMessages(['earned_score' => 'Score cannot exceed homework max score.']);
            }
        }

        return DB::transaction(function () use ($submission, $actor, $earnedScore, $feedback, $newStatus, $release): HomeworkSubmission {
            $oldScore = $submission->earned_score;
            $oldStatus = $submission->status->value;

            $submission->update([
                'earned_score' => $earnedScore !== null ? number_format($earnedScore, 2, '.', '') : $submission->earned_score,
                'feedback' => $feedback,
                'status' => $newStatus,
                'graded_by' => $actor->id,
                'graded_at' => now(),
                'released_at' => $release ? now() : $submission->released_at,
            ]);

            HomeworkGradingLog::query()->create([
                'homework_submission_id' => $submission->id,
                'actor_id' => $actor->id,
                'action' => $release ? 'graded_and_released' : $newStatus->value,
                'old_score' => $oldScore,
                'new_score' => $submission->earned_score,
                'old_status' => $oldStatus,
                'new_status' => $newStatus->value,
                'note' => $feedback,
                'created_at' => now(),
            ]);

            $student = $submission->student;
            if ($student !== null) {
                if ($newStatus === SubmissionStatus::ResubmissionRequired) {
                    $this->notifier->notifyStudentAndGuardians(
                        $student,
                        'resubmission_requested',
                        "Resubmission requested: {$submission->homework->title}",
                        "مطلوب إعادة تسليم الواجب: {$submission->homework->title}",
                        $feedback ?: 'Please review teacher feedback and resubmit.',
                        $feedback ?: 'يرجى مراجعة ملاحظات المعلم وإعادة التسليم.',
                        true, // URGENT: bypasses digest
                        ['homework_id' => $submission->homework_id, 'submission_id' => $submission->id],
                    );
                } elseif ($release) {
                    $this->notifier->notifyStudentAndGuardians(
                        $student,
                        'grade_released',
                        "Homework grade released: {$submission->homework->title}",
                        "تم إعلان درجة الواجب: {$submission->homework->title}",
                        "Score: {$submission->earned_score}",
                        "الدرجة: {$submission->earned_score}",
                        true, // URGENT: bypasses digest
                        ['homework_id' => $submission->homework_id, 'submission_id' => $submission->id],
                    );
                }
            }

            return $submission->fresh(['gradingLogs']) ?? $submission;
        });
    }

    /**
     * Releases all graded submissions for a homework item and sends urgent notifications.
     */
    public function releaseHomeworkGrades(Homework $homework, User $actor): int
    {
        return DB::transaction(function () use ($homework, $actor): int {
            $now = now();
            $homework->update(['grades_released_at' => $now]);

            $submissions = HomeworkSubmission::query()
                ->with('student')
                ->where('homework_id', $homework->id)
                ->where('status', SubmissionStatus::Graded->value)
                ->whereNull('released_at')
                ->get();

            foreach ($submissions as $sub) {
                $sub->update(['released_at' => $now]);
                HomeworkGradingLog::query()->create([
                    'homework_submission_id' => $sub->id,
                    'actor_id' => $actor->id,
                    'action' => 'released',
                    'old_score' => $sub->earned_score,
                    'new_score' => $sub->earned_score,
                    'old_status' => $sub->status->value,
                    'new_status' => $sub->status->value,
                    'note' => 'Batch grade release',
                    'created_at' => $now,
                ]);

                if ($sub->student !== null) {
                    $this->notifier->notifyStudentAndGuardians(
                        $sub->student,
                        'grade_released',
                        "Homework grade released: {$homework->title}",
                        "تم إعلان درجة الواجب: {$homework->title}",
                        "Score: {$sub->earned_score}",
                        "الدرجة: {$sub->earned_score}",
                        true,
                        ['homework_id' => $homework->id, 'submission_id' => $sub->id],
                    );
                }
            }

            return $submissions->count();
        });
    }

    /**
     * Enforces answer secrecy: correct answers and explanations are NEVER exposed before release.
     */
    public function shouldRevealAnswers(Homework $homework, ?HomeworkSubmission $submission): bool
    {
        if ($homework->show_answers_after === 'never') {
            return false;
        }

        if ($homework->show_answers_after === 'after_due_date') {
            return $homework->due_at !== null && now()->greaterThan($homework->due_at);
        }

        return $homework->grades_released_at !== null || ($submission !== null && $submission->released_at !== null);
    }
}
