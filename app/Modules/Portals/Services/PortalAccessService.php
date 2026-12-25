<?php

declare(strict_types=1);

namespace App\Modules\Portals\Services;

use App\Models\User;
use App\Modules\Portals\Models\PortalDocumentDownloadLog;
use App\Modules\Portals\Models\PortalNotificationPreference;
use App\Modules\SchoolSetup\Models\SchoolModuleSetting;
use App\Modules\SchoolSetup\Support\ModuleRegistry;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

final class PortalAccessService
{
    public function resolveStudentForUser(User $user): Student
    {
        $student = Student::query()
            ->where('user_id', $user->id)
            ->first();

        if ($student === null) {
            abort(403, 'No student profile is linked to your account.');
        }

        $enrollment = $this->resolveActiveEnrollment($student);
        if ($enrollment !== null) {
            $stage = $enrollment->gradeLevel->stage;
            if (! $stage->student_portal_enabled) {
                abort(403, 'Student portal access is disabled for your educational stage.');
            }
        }

        return $student;
    }

    public function resolveActiveEnrollment(Student $student): ?StudentEnrollment
    {
        return StudentEnrollment::query()
            ->with(['academicYear', 'gradeLevel.stage', 'schoolClass'])
            ->where('student_id', $student->id)
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->orderByDesc('academic_year_id')
            ->orderByDesc('id')
            ->first();
    }

    public function resolveGuardianForUser(User $user): Guardian
    {
        $guardian = Guardian::query()
            ->where('user_id', $user->id)
            ->first();

        if ($guardian === null) {
            abort(403, 'No guardian profile is linked to your account.');
        }

        return $guardian;
    }

    /**
     * Returns ONLY active, unblocked student links for the guardian.
     *
     * @return Collection<int, StudentGuardian>
     */
    public function unblockedGuardianLinks(Guardian $guardian): Collection
    {
        return StudentGuardian::query()
            ->with(['student'])
            ->where('guardian_id', $guardian->id)
            ->where('portal_access_blocked', false)
            ->where(static function ($q): void {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', now()->toDateString());
            })
            ->whereHas('student')
            ->orderByDesc('is_primary_contact')
            ->orderBy('id')
            ->get();
    }

    /**
     * Strictly enforces IDOR protection: aborts with 403 if the student is unlinked or blocked.
     */
    public function assertGuardianCanAccessStudent(Guardian $guardian, int $studentId): StudentGuardian
    {
        $link = StudentGuardian::query()
            ->with(['student'])
            ->where('guardian_id', $guardian->id)
            ->where('student_id', $studentId)
            ->where('portal_access_blocked', false)
            ->where(static function ($q): void {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', now()->toDateString());
            })
            ->first();

        if ($link === null) {
            abort(403, 'You do not have portal access to this student.');
        }

        return $link;
    }

    public function setGuardianPortalBlock(
        StudentGuardian $studentGuardian,
        bool $blocked,
        ?string $reason,
        User $actor,
    ): StudentGuardian {
        $studentGuardian->portal_access_blocked = $blocked;
        $studentGuardian->portal_blocked_by = $blocked ? $actor->id : null;
        $studentGuardian->portal_blocked_at = $blocked ? Carbon::now() : null;
        $studentGuardian->portal_block_reason = $blocked ? $reason : null;
        $studentGuardian->save();

        Log::info('portals.guardian_access_updated', [
            'student_guardian_id' => $studentGuardian->id,
            'guardian_id' => $studentGuardian->guardian_id,
            'student_id' => $studentGuardian->student_id,
            'blocked' => $blocked,
            'reason' => $reason,
            'actor_id' => $actor->id,
        ]);

        return $studentGuardian;
    }

    public function isFinanceEnabledForLink(StudentGuardian $link): bool
    {
        if (! $link->can_view_financial) {
            return false;
        }

        if (ModuleRegistry::find('finance') === null) {
            return false;
        }

        return SchoolModuleSetting::query()
            ->where('module_key', 'finance')
            ->where('is_enabled', true)
            ->exists();
    }

    public function logDocumentDownload(
        User $user,
        int $studentId,
        string $documentType,
        int $documentId,
        ?string $ipAddress,
    ): PortalDocumentDownloadLog {
        return PortalDocumentDownloadLog::query()->create([
            'user_id' => $user->id,
            'student_id' => $studentId,
            'document_type' => $documentType,
            'document_id' => $documentId,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }

    public function getOrCreatePreferences(User $user): PortalNotificationPreference
    {
        return PortalNotificationPreference::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'digest_enabled' => true,
                'attendance_alerts' => true,
                'homework_alerts' => true,
                'exam_alerts' => true,
                'result_alerts' => true,
            ],
        );
    }
}
