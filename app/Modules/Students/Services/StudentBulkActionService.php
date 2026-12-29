<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Phase 12 (R-2): Dedicated bulk mutation service extracted from StudentController.
 */
final class StudentBulkActionService
{
    /**
     * @param  Builder<Student>|null  $matchingQuery
     * @param  list<int>  $studentIds
     */
    public function applyBulkStatus(
        User $actor,
        string $status,
        bool $selectAllMatching,
        bool $confirmed,
        ?Builder $matchingQuery,
        array $studentIds,
    ): int {
        if ($selectAllMatching) {
            abort_unless($confirmed, 422, 'Explicit confirmation is required for bulk updates across all matching results.');
            abort_if($matchingQuery === null, 422, 'Matching query is required.');

            return $matchingQuery->update(['status' => $status]);
        }

        return Student::query()
            ->visibleTo($actor)
            ->whereIn('id', $studentIds)
            ->update(['status' => $status]);
    }

    /**
     * @param  Builder<Student>|null  $matchingQuery
     * @param  list<int>  $studentIds
     */
    public function applyBulkPlatformAccess(
        User $actor,
        bool $suspend,
        string $type,
        ?string $reason,
        ?string $suspendedUntil,
        bool $selectAllMatching,
        bool $confirmed,
        ?Builder $matchingQuery,
        array $studentIds,
    ): int {
        $payload = $suspend
            ? [
                'is_platform_suspended' => true,
                'platform_suspension_type' => $type,
                'platform_suspended_reason' => ($reason !== null && $reason !== '') ? $reason : null,
                'platform_suspended_until' => ($suspendedUntil !== null && $suspendedUntil !== '') ? Carbon::parse($suspendedUntil) : null,
                'platform_suspended_at' => now(),
                'platform_suspended_by' => $actor->id,
                'unblock_requested_at' => null,
                'unblock_request_note' => null,
            ]
            : [
                'is_platform_suspended' => false,
                'platform_suspension_type' => null,
                'platform_suspended_reason' => null,
                'platform_suspended_until' => null,
                'platform_suspended_at' => null,
                'platform_suspended_by' => null,
                'unblock_requested_at' => null,
                'unblock_request_note' => null,
            ];

        if ($selectAllMatching) {
            abort_unless($confirmed, 422, 'Explicit confirmation is required for bulk platform updates across all matching results.');
            abort_if($matchingQuery === null, 422, 'Matching query is required.');

            return $matchingQuery->update($payload);
        }

        return Student::query()
            ->visibleTo($actor)
            ->whereIn('id', $studentIds)
            ->update($payload);
    }
}
