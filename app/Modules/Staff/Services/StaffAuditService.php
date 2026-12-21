<?php

declare(strict_types=1);

namespace App\Modules\Staff\Services;

use App\Models\User;
use App\Modules\Staff\Models\StaffActivityLog;
use App\Modules\Staff\Models\StaffProfile;

final class StaffAuditService
{
    /** @var list<string> */
    private const array BLOCKED_KEYS = ['password', 'national_id', 'token', 'secret'];

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        StaffProfile $staff,
        string $eventType,
        string $summary,
        ?User $actor = null,
        array $metadata = [],
    ): StaffActivityLog {
        $safe = [];
        foreach ($metadata as $k => $v) {
            $lower = strtolower((string) $k);
            $skip = false;
            foreach (self::BLOCKED_KEYS as $blocked) {
                if (str_contains($lower, $blocked)) {
                    $skip = true;
                    break;
                }
            }
            if (! $skip) {
                $safe[$k] = $v;
            }
        }

        return StaffActivityLog::query()->create([
            'staff_profile_id' => $staff->id,
            'actor_user_id' => $actor?->id,
            'event_type' => $eventType,
            'summary' => $summary,
            'metadata' => $safe === [] ? null : $safe,
            'created_at' => now(),
        ]);
    }
}
