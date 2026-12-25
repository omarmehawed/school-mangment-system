<?php

declare(strict_types=1);

namespace App\Modules\Learning\Jobs;

use App\Modules\Learning\Enums\HomeworkStatus;
use App\Modules\Learning\Models\Homework;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Idempotently closes published homework whose due_at has passed when allow_late is false.
 */
final class CloseExpiredHomeworkJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(): void
    {
        Homework::query()
            ->where('status', HomeworkStatus::Published->value)
            ->where('allow_late', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->update(['status' => HomeworkStatus::Closed->value]);
    }
}
