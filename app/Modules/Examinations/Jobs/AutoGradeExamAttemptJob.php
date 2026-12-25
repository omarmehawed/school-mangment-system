<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Jobs;

use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Services\ExamGradingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Idempotently auto-grades objective answers on a submitted or auto-submitted online exam attempt,
 * writing normalized question scores, exam scores, append-only grading logs, and applying
 * attempts_allowed + scoring_rule (best|latest|first|average) across completed attempts.
 */
final class AutoGradeExamAttemptJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly int $attemptId,
    ) {}

    public function handle(ExamGradingService $gradingService): void
    {
        $attempt = ExamAttempt::query()
            ->with(['exam', 'answers'])
            ->find($this->attemptId);

        if ($attempt === null) {
            return;
        }

        if (! in_array($attempt->status, [
            AttemptLifecycleStatus::Submitted,
            AttemptLifecycleStatus::AutoSubmitted,
            AttemptLifecycleStatus::Graded,
        ], true)) {
            return;
        }

        $gradingService->gradeOnlineAttempt($attempt);
    }
}
