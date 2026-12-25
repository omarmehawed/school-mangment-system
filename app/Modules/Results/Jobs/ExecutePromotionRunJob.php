<?php

declare(strict_types=1);

namespace App\Modules\Results\Jobs;

use App\Modules\Results\Enums\PromotionRunStatus;
use App\Modules\Results\Models\PromotionRun;
use App\Modules\Results\Services\AcademicYearPromotionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class ExecutePromotionRunJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly int $promotionRunId,
        public readonly int $executorId,
    ) {}

    public function handle(AcademicYearPromotionService $promotionService): void
    {
        $run = PromotionRun::query()->find($this->promotionRunId);
        if ($run === null) {
            return;
        }

        try {
            $promotionService->executeRun($run, $this->executorId);
        } catch (\Throwable $e) {
            $summary = $run->summary_snapshot ?? [];
            $summary['error'] = $e->getMessage();
            $run->status = PromotionRunStatus::Failed;
            $run->summary_snapshot = $summary;
            $run->save();

            throw $e;
        }
    }
}
