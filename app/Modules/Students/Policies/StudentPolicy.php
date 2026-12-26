<?php

declare(strict_types=1);

namespace App\Modules\Students\Policies;

use App\Models\User;
use App\Modules\Students\Models\Student;

final class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        if (! $user->can('students.view') && ! $user->can('students.profile.view')) {
            return false;
        }

        return Student::query()->visibleTo($user)->whereKey($student->id)->exists();
    }

    public function update(User $user, Student $student): bool
    {
        if (! $user->can('students.update') && ! $user->can('students.profile.edit')) {
            return false;
        }

        return Student::query()->visibleTo($user)->whereKey($student->id)->exists();
    }

    public function archive(User $user, Student $student): bool
    {
        if (! $user->can('students.archive')) {
            return false;
        }

        return Student::query()->visibleTo($user)->whereKey($student->id)->exists();
    }
}
