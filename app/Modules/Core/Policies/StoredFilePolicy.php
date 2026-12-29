<?php

declare(strict_types=1);

namespace App\Modules\Core\Policies;

use App\Models\User;
use App\Modules\Core\Enums\FileCategory;
use App\Modules\Core\Models\StoredFile;
use App\Modules\Finance\Support\FinanceBranchScope;
use App\Modules\Portals\Enums\GuardianAbility;
use App\Modules\Portals\Models\StudentTransferRequest;
use App\Modules\Portals\Policies\GuardianAccessPolicy;
use App\Modules\Students\Models\Student;

/**
 * FS-2: Central ownership & permission policy for downloading any StoredFile.
 */
final class StoredFilePolicy
{
    public function canDownload(User $user, StoredFile $file): bool
    {
        if ($user->isSchoolAdministrator()) {
            return true;
        }

        if ($file->uploaded_by !== null && (int) $file->uploaded_by === (int) $user->id) {
            return true;
        }

        return match ($file->category) {
            FileCategory::TransferAttachment->value => $this->canDownloadTransferAttachment($user, $file),
            FileCategory::AdmissionDocument->value => $this->canDownloadAdmissionDocument($user, $file),
            FileCategory::FinancialDocument->value,
            FileCategory::ExpenseReceipt->value,
            FileCategory::PosSlip->value => $this->canDownloadFinancialFile($user, $file),
            FileCategory::StudentDocument->value => $this->canDownloadStudentDocument($user, $file),
            default => $this->userCanAccessBranch($user, $file->branch_id),
        };
    }

    private function canDownloadTransferAttachment(User $user, StoredFile $file): bool
    {
        if ($file->owner_id === null) {
            return false;
        }

        $transfer = StudentTransferRequest::query()->find($file->owner_id);
        if ($transfer === null) {
            return false;
        }

        if ((int) $transfer->requested_by_user_id === (int) $user->id) {
            return true;
        }

        $student = Student::query()->find($transfer->student_id);
        if ($student !== null && (int) $student->user_id === (int) $user->id) {
            return true;
        }

        if ($student !== null && app(GuardianAccessPolicy::class)->canAccess($user, $student, GuardianAbility::Any)) {
            return true;
        }

        if ($user->hasAnyPermission(['student_affairs.view', 'students.view', 'students.profile.view'])) {
            return $this->userCanAccessBranch($user, $file->branch_id);
        }

        return false;
    }

    private function canDownloadAdmissionDocument(User $user, StoredFile $file): bool
    {
        if (! $user->hasAnyPermission(['admission_applications.view', 'admission_applications.review', 'admission.applications.view'])) {
            return false;
        }

        return $this->userCanAccessBranch($user, $file->branch_id);
    }

    private function canDownloadFinancialFile(User $user, StoredFile $file): bool
    {
        if ($user->hasAnyPermission(['finance.view', 'finance.expenses.view', 'finance.payments.view', 'finance.invoices.view'])) {
            $allowed = FinanceBranchScope::allowedBranchIds($user);

            return $allowed === null || ($file->branch_id !== null && in_array((int) $file->branch_id, $allowed, true));
        }

        return false;
    }

    private function canDownloadStudentDocument(User $user, StoredFile $file): bool
    {
        if ($user->hasAnyPermission(['students.documents.view', 'students.view'])) {
            return $this->userCanAccessBranch($user, $file->branch_id);
        }

        return false;
    }

    private function userCanAccessBranch(User $user, ?int $branchId): bool
    {
        if ($user->isSchoolAdministrator()) {
            return true;
        }

        $allowed = FinanceBranchScope::allowedBranchIds($user);
        if ($allowed === null) {
            return true;
        }

        return $branchId !== null && in_array($branchId, $allowed, true);
    }
}
