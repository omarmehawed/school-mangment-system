<?php

declare(strict_types=1);

namespace App\Modules\Finance\Core;

use App\Modules\Finance\Enums\PaymentAttemptStatus;
use App\Modules\Finance\Models\PaymentAttempt;
use Illuminate\Support\Facades\DB;

/**
 * F-11: Append-only payment attempt lifecycle tracking.
 *
 * - Never overwrites or deletes previous attempts when a parent retries.
 * - Logs every status transition in payment_attempt_status_changes.
 * - Transitions stale initiated/pending attempts past TTL to `unknown` (NEVER auto-failed).
 */
final class PaymentAttemptTrackingService
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function recordTransition(
        PaymentAttempt $attempt,
        PaymentAttemptStatus $toStatus,
        ?string $reason = null,
        ?int $actorUserId = null,
        array $metadata = [],
    ): PaymentAttempt {
        return DB::transaction(static function () use ($attempt, $toStatus, $reason, $actorUserId, $metadata): PaymentAttempt {
            /** @var PaymentAttempt $locked */
            $locked = PaymentAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $locked->status->value;

            $updates = ['status' => $toStatus];
            if ($reason !== null) {
                $updates['failure_reason'] = $reason;
            }
            if (in_array($toStatus, [PaymentAttemptStatus::Completed, PaymentAttemptStatus::Succeeded, PaymentAttemptStatus::Failed, PaymentAttemptStatus::Cancelled], true)) {
                $updates['completed_at'] = $locked->completed_at ?? now();
            }

            $locked->update($updates);

            DB::table('payment_attempt_status_changes')->insert([
                'payment_attempt_id' => $locked->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus->value,
                'reason' => $reason,
                'metadata' => $metadata !== [] ? json_encode($metadata) : null,
                'actor_user_id' => $actorUserId,
                'occurred_at' => now(),
            ]);

            return $locked->fresh() ?? $locked;
        });
    }

    /**
     * Marks stale initiated/pending/redirected attempts past TTL as `unknown` (never `failed`),
     * so finance staff can investigate via F-12 Reconciliation.
     */
    public function markStaleAttemptsUnknown(int $ttlMinutes = 30): int
    {
        $cutoff = now()->subMinutes(max(1, $ttlMinutes));

        $stale = PaymentAttempt::query()
            ->whereIn('status', [
                PaymentAttemptStatus::Initiated->value,
                PaymentAttemptStatus::Pending->value,
                PaymentAttemptStatus::Redirected->value,
            ])
            ->where('created_at', '<=', $cutoff)
            ->get();

        $count = 0;
        foreach ($stale as $attempt) {
            $this->recordTransition(
                $attempt,
                PaymentAttemptStatus::Unknown,
                "No gateway confirmation received within {$ttlMinutes} minutes; marked unknown for reconciliation."
            );
            $count++;
        }

        return $count;
    }
}
