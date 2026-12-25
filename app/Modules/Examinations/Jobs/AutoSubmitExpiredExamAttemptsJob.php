<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Jobs;

use App\Modules\Examinations\Enums\AttemptLifecycleStatus;
use App\Modules\Examinations\Models\ExamAttempt;
use App\Modules\Examinations\Models\ExaminationSetting;
use App\Modules\Examinations\StateMachines\AttemptLifecycleMachine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Idempotently transitions expired in-progress online exam attempts whose
 * deadline_at + autosave_grace_seconds <= now() to auto_submitted (status ONLY;
 * NEVER alters answers) and dispatches AutoGradeExamAttemptJob.
 */
final class AutoSubmitExpiredExamAttemptsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(AttemptLifecycleMachine $attemptMachine): void
    {
        $now = Carbon::now();

        $settings = ExaminationSetting::query()->get(['branch_id', 'autosave_grace_seconds']);
        $globalGrace = 15;
        /** @var array<int, int> $branchGrace */
        $branchGrace = [];

        foreach ($settings as $setting) {
            if ($setting->branch_id === null) {
                $globalGrace = max(0, (int) $setting->autosave_grace_seconds);
            } else {
                $branchGrace[(int) $setting->branch_id] = max(0, (int) $setting->autosave_grace_seconds);
            }
        }

        $candidates = ExamAttempt::query()
            ->with('exam:id,branch_id')
            ->where('status', AttemptLifecycleStatus::InProgress->value)
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<=', $now)
            ->get();

        foreach ($candidates as $candidate) {
            if ($candidate->deadline_at === null) {
                continue;
            }

            $branchId = $candidate->exam !== null ? (int) $candidate->exam->branch_id : null;
            $graceSeconds = ($branchId !== null && isset($branchGrace[$branchId]))
                ? $branchGrace[$branchId]
                : $globalGrace;

            $graceDeadline = $candidate->deadline_at->copy()->addSeconds($graceSeconds);
            if ($now->lt($graceDeadline)) {
                continue;
            }

            $transitioned = DB::transaction(static function () use ($candidate, $attemptMachine): bool {
                /** @var ExamAttempt|null $locked */
                $locked = ExamAttempt::query()
                    ->whereKey($candidate->id)
                    ->lockForUpdate()
                    ->first();

                if ($locked === null || $locked->status !== AttemptLifecycleStatus::InProgress) {
                    return false;
                }

                $attemptMachine->transition(
                    attempt: $locked,
                    to: AttemptLifecycleStatus::AutoSubmitted,
                    actor: null,
                    reason: 'Auto-submitted after deadline and autosave grace period elapsed.',
                );

                return true;
            });

            if ($transitioned) {
                AutoGradeExamAttemptJob::dispatch($candidate->id);
            }
        }
    }
}
