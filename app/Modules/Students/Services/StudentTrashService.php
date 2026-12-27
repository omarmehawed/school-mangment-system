<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\Auth\Enums\AccountStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class StudentTrashService
{
    public function softDeleteStudent(Student $student, int $actorId, ?string $reason = null): void
    {
        DB::transaction(function () use ($student, $actorId, $reason): void {
            $guardians = $student->guardians()->get(['guardians.id', 'guardians.user_id']);
            $studentUserId = $student->user_id;

            $student->forceFill([
                'deleted_by' => $actorId,
                'deletion_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            ])->saveQuietly();
            $student->delete();

            // 1. Immediately disable & revoke active sessions for the deleted student's login account
            if ($studentUserId !== null) {
                $this->disableAndRevokeUser((int) $studentUserId);
            }

            // 2. Smart Guardian Access Logic:
            //    - If guardian has >= 1 other non-trashed child -> KEEP guardian ACTIVE (deleted child is auto-hidden).
            //    - If guardian has NO other non-trashed children -> DISABLE guardian login & revoke sessions.
            foreach ($guardians as $guardian) {
                if ($guardian->user_id === null) {
                    continue;
                }

                $hasOtherActiveChildren = Student::query()
                    ->whereNull('students.deleted_at')
                    ->whereHas('guardians', static fn ($q) => $q->where('guardians.id', $guardian->id))
                    ->exists();

                if (! $hasOtherActiveChildren) {
                    $this->disableAndRevokeUser((int) $guardian->user_id);
                }
            }
        });
    }

    public function restoreStudent(int $studentId, int $actorId): Student
    {
        return DB::transaction(function () use ($studentId, $actorId): Student {
            $student = Student::onlyTrashed()->findOrFail($studentId);
            $student->restore();
            $student->forceFill([
                'deleted_by' => null,
                'deletion_reason' => null,
                'updated_by' => $actorId,
            ])->saveQuietly();

            // Re-enable student's linked user account if it was disabled
            if ($student->user_id !== null) {
                $user = User::withTrashed()->find($student->user_id);
                if ($user !== null && ! $user->trashed() && $user->status === AccountStatus::Disabled) {
                    $user->update(['status' => AccountStatus::Active]);
                }
            }

            // Re-enable any guardian whose account was disabled when all their children were trashed
            $guardianUserIds = Guardian::query()
                ->whereHas('students', static fn ($q) => $q->where('students.id', $student->id))
                ->whereNotNull('user_id')
                ->pluck('user_id');

            if ($guardianUserIds->isNotEmpty()) {
                User::query()
                    ->whereIn('id', $guardianUserIds)
                    ->where('status', AccountStatus::Disabled->value)
                    ->update(['status' => AccountStatus::Active->value]);
            }

            return $student;
        });
    }

    private function disableAndRevokeUser(int $userId): void
    {
        User::query()->where('id', $userId)->update(['status' => AccountStatus::Disabled->value]);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $userId)->delete();
        }
    }
}
