<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Deliverable 3: System-wide strict anti-duplication validation across Students, Guardians, and Users.
 * Prevents duplicate National IDs, Emails (case-insensitive), and Phone numbers (normalized digits)
 * while still allowing a single Guardian record to be linked to multiple sibling students.
 */
final class IdentityUniquenessService
{
    public static function normalizeNationalId(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $clean = preg_replace('/[\s\-]+/', '', trim($value)) ?? '';

        return $clean !== '' ? strtoupper($clean) : null;
    }

    public static function normalizeEmail(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $clean = strtolower(trim($value));

        return $clean !== '' ? $clean : null;
    }

    public static function normalizePhone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return $digits !== '' ? $digits : null;
    }

    /**
     * @throws ValidationException
     */
    public function assertUniqueForStudent(
        ?string $nationalId,
        ?string $email,
        ?string $phone,
        ?int $ignoreStudentId = null,
        ?int $ignoreUserId = null,
    ): void {
        $errors = [];

        $normId = self::normalizeNationalId($nationalId);
        if ($normId !== null) {
            $dupStudent = Student::query()
                ->when($ignoreStudentId !== null, static fn ($q) => $q->where('id', '!=', $ignoreStudentId))
                ->whereNotNull('identification_number')
                ->get(['id', 'identification_number'])
                ->contains(static fn (Student $s): bool => self::normalizeNationalId($s->identification_number) === $normId);

            if ($dupStudent) {
                $errors['identification_number'] = app()->getLocale() === 'ar'
                    ? 'الرقم القومي / الهوية مسجل بالفعل لطالب آخر.'
                    : 'This National ID is already registered to another student.';
            }
        }

        $normEmail = self::normalizeEmail($email);
        if ($normEmail !== null) {
            $dupStudentEmail = Student::query()
                ->when($ignoreStudentId !== null, static fn ($q) => $q->where('id', '!=', $ignoreStudentId))
                ->whereRaw('LOWER(TRIM(personal_email)) = ?', [$normEmail])
                ->exists();
            $dupGuardianEmail = Guardian::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$normEmail])
                ->exists();
            $dupUserEmail = User::query()
                ->when($ignoreUserId !== null, static fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->whereRaw('LOWER(TRIM(email)) = ?', [$normEmail])
                ->exists();

            if ($dupStudentEmail || $dupGuardianEmail || $dupUserEmail) {
                $errors['personal_email'] = app()->getLocale() === 'ar'
                    ? 'البريد الإلكتروني مستخدم بالفعل في حساب أو ملف آخر.'
                    : 'This email address is already registered in the system.';
            }
        }

        $normPhone = self::normalizePhone($phone);
        if ($normPhone !== null) {
            $dupStudentPhone = Student::query()
                ->when($ignoreStudentId !== null, static fn ($q) => $q->where('id', '!=', $ignoreStudentId))
                ->whereNotNull('primary_phone')
                ->get(['id', 'primary_phone'])
                ->contains(static fn (Student $s): bool => self::normalizePhone($s->primary_phone) === $normPhone);

            if ($dupStudentPhone) {
                $errors['primary_phone'] = app()->getLocale() === 'ar'
                    ? 'رقم الهاتف مسجل بالفعل لطالب آخر.'
                    : 'This phone number is already registered to another student.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @throws ValidationException
     */
    public function assertUniqueForGuardian(
        ?string $nationalId,
        ?string $email,
        ?string $phone,
        ?int $ignoreGuardianId = null,
        ?int $ignoreUserId = null,
    ): void {
        $errors = [];

        $normId = self::normalizeNationalId($nationalId);
        if ($normId !== null && Schema::hasColumn('guardians', 'identification_number')) {
            $dupGuardianId = Guardian::query()
                ->when($ignoreGuardianId !== null, static fn ($q) => $q->where('id', '!=', $ignoreGuardianId))
                ->whereNotNull('identification_number')
                ->get(['id', 'identification_number'])
                ->contains(static fn (Guardian $g): bool => self::normalizeNationalId($g->identification_number) === $normId);

            if ($dupGuardianId) {
                $errors['identification_number'] = app()->getLocale() === 'ar'
                    ? 'الرقم القومي مسجل بالفعل لولي أمر آخر.'
                    : 'This National ID is already registered to another guardian.';
            }
        }

        $normEmail = self::normalizeEmail($email);
        if ($normEmail !== null) {
            $dupGuardianEmail = Guardian::query()
                ->when($ignoreGuardianId !== null, static fn ($q) => $q->where('id', '!=', $ignoreGuardianId))
                ->whereRaw('LOWER(TRIM(email)) = ?', [$normEmail])
                ->exists();
            $dupStudentEmail = Student::query()
                ->whereRaw('LOWER(TRIM(personal_email)) = ?', [$normEmail])
                ->exists();
            $dupUserEmail = User::query()
                ->when($ignoreUserId !== null, static fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->whereRaw('LOWER(TRIM(email)) = ?', [$normEmail])
                ->exists();

            if ($dupGuardianEmail || $dupStudentEmail || $dupUserEmail) {
                $errors['email'] = app()->getLocale() === 'ar'
                    ? 'البريد الإلكتروني مستخدم بالفعل في النظام.'
                    : 'This email address is already registered in the system.';
            }
        }

        $normPhone = self::normalizePhone($phone);
        if ($normPhone !== null) {
            $dupGuardianPhone = Guardian::query()
                ->when($ignoreGuardianId !== null, static fn ($q) => $q->where('id', '!=', $ignoreGuardianId))
                ->whereNotNull('primary_phone')
                ->get(['id', 'primary_phone'])
                ->contains(static fn (Guardian $g): bool => self::normalizePhone($g->primary_phone) === $normPhone);

            if ($dupGuardianPhone) {
                $errors['primary_phone'] = app()->getLocale() === 'ar'
                    ? 'رقم الهاتف مسجل بالفعل لولي أمر آخر. يمكنك ربط ولي الأمر الحالي بأكثر من طالب.'
                    : 'This phone number is already registered to another guardian. Link the existing guardian to add siblings.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
