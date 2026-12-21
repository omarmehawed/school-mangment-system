<?php

declare(strict_types=1);

namespace App\Modules\Students\Services;

use App\Models\User;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\AdmissionApplication;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentStatusHistory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StudentNumberService
{
    public function generateStudentNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "STU-{$year}-";
        $seq = Student::withTrashed()->where('student_number', 'like', "{$prefix}%")->count() + 1;

        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $seq++;
        } while (Student::withTrashed()->where('student_number', $candidate)->exists());

        return $candidate;
    }

    public function generateApplicationNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "ADM-{$year}-";
        $seq = AdmissionApplication::query()->where('application_number', 'like', "{$prefix}%")->count() + 1;

        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $seq++;
        } while (AdmissionApplication::query()->where('application_number', $candidate)->exists());

        return $candidate;
    }

    public function generateEnrollmentNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "ENR-{$year}-";
        $seq = StudentEnrollment::query()->where('enrollment_number', 'like', "{$prefix}%")->count() + 1;

        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $seq++;
        } while (StudentEnrollment::query()->where('enrollment_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Potential duplicate lookup for manual review — NEVER auto-merges student records.
     *
     * @param  array{
     *   first_name_en?: string|null,
     *   last_name_en?: string|null,
     *   first_name_ar?: string|null,
     *   last_name_ar?: string|null,
     *   date_of_birth?: string|null,
     *   guardian_phone?: string|null
     * }  $criteria
     * @return Collection<int, Student>
     */
    public function findPotentialDuplicates(array $criteria): Collection
    {
        $firstEn = trim((string) ($criteria['first_name_en'] ?? ''));
        $lastEn = trim((string) ($criteria['last_name_en'] ?? ''));
        $firstAr = trim((string) ($criteria['first_name_ar'] ?? ''));
        $lastAr = trim((string) ($criteria['last_name_ar'] ?? ''));
        $dob = trim((string) ($criteria['date_of_birth'] ?? ''));
        $guardianPhone = trim((string) ($criteria['guardian_phone'] ?? ''));

        if ($firstEn === '' && $firstAr === '' && $guardianPhone === '') {
            return new Collection;
        }

        return Student::query()
            ->where(static function ($q) use ($firstEn, $lastEn, $firstAr, $lastAr, $dob, $guardianPhone): void {
                if ($firstEn !== '' && $lastEn !== '') {
                    $q->orWhere(static function ($sub) use ($firstEn, $lastEn, $dob): void {
                        $sub->where('first_name_en', $firstEn)->where('last_name_en', $lastEn);
                        if ($dob !== '') {
                            $sub->whereDate('date_of_birth', $dob);
                        }
                    });
                }

                if ($firstAr !== '' && $lastAr !== '') {
                    $q->orWhere(static function ($sub) use ($firstAr, $lastAr, $dob): void {
                        $sub->where('first_name_ar', $firstAr)->where('last_name_ar', $lastAr);
                        if ($dob !== '') {
                            $sub->whereDate('date_of_birth', $dob);
                        }
                    });
                }

                if ($guardianPhone !== '') {
                    $q->orWhereHas('guardians', static function ($g) use ($guardianPhone): void {
                        $g->where('primary_phone', $guardianPhone);
                    });
                }
            })
            ->limit(10)
            ->get();
    }

    public function changeStatus(Student $student, StudentStatus $target, string $reason, User $actor): Student
    {
        $old = $student->status;

        if ($old === $target) {
            return $student;
        }

        if (! $old->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => __('Invalid student status transition.'),
            ]);
        }

        return DB::transaction(function () use ($student, $old, $target, $reason, $actor): Student {
            $student->update([
                'status' => $target,
                'updated_by' => $actor->id,
            ]);

            StudentStatusHistory::query()->create([
                'student_id' => $student->id,
                'old_status' => $old->value,
                'new_status' => $target->value,
                'changed_by' => $actor->id,
                'reason' => $reason,
                'changed_at' => now(),
            ]);

            return $student->refresh();
        });
    }
}
