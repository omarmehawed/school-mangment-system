<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use App\Services\OfficialPhotoValidatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class OfficialPhotoController extends Controller
{
    public function __construct(
        private readonly OfficialPhotoValidatorService $validator,
    ) {}

    /**
     * Authenticated user updates their own profile photo.
     * STRICT: Students are READ-ONLY and receive 403 Forbidden.
     */
    public function updateSelf(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($this->isPureStudent($user)) {
            abort(403, __('Students are not permitted to change their official profile photo.'));
        }

        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'allow_off_white_override' => ['nullable', 'boolean'],
        ]);

        $allowOverride = $this->canUseOffWhiteOverride($user)
            && (bool) ($validated['allow_off_white_override'] ?? false);

        $path = $this->validator->validateAndStore(
            $request->file('photo'),
            'users',
            $allowOverride,
            $user->avatar_path,
        );

        $user->update(['avatar_path' => $path]);

        // Keep linked StaffProfile or Guardian synced automatically
        StaffProfile::query()->where('user_id', $user->id)->update(['photo_path' => $path]);
        Guardian::query()->where('user_id', $user->id)->update(['profile_photo_path' => $path]);

        return back()->with('success', __('Official profile photo updated successfully.'));
    }

    public function destroySelf(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($this->isPureStudent($user)) {
            abort(403, __('Students are not permitted to remove their official profile photo.'));
        }

        $this->validator->deleteStored($user->avatar_path);
        $user->update(['avatar_path' => null]);
        StaffProfile::query()->where('user_id', $user->id)->update(['photo_path' => null]);
        Guardian::query()->where('user_id', $user->id)->update(['profile_photo_path' => null]);

        return back()->with('success', __('Profile photo removed.'));
    }

    /**
     * Parent Portal: Guardian uploads/updates their linked child's official student photo.
     * STRICT IDOR protection + NO off-white override allowed.
     */
    public function updateChildByParent(Request $request, Student $student): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $guardian = Guardian::query()->where('user_id', $user->id)->first();
        $isLinked = $guardian !== null && StudentGuardian::query()
            ->where('guardian_id', $guardian->id)
            ->where('student_id', $student->id)
            ->exists();

        abort_unless($isLinked, 403, __('You are not authorized to update this student photo.'));

        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ]);

        $path = $this->validator->validateAndStore(
            $request->file('photo'),
            'students',
            false, // Parents cannot bypass white-background validation
            $student->photo_path ?: $student->profile_photo_path,
        );

        $student->update([
            'photo_path' => $path,
            'profile_photo_path' => $path,
            'updated_by' => $user->id,
        ]);

        if ($student->user_id !== null) {
            User::query()->where('id', $student->user_id)->update(['avatar_path' => $path]);
        }

        return back()->with('success', __('Student official photo updated successfully.'));
    }

    /**
     * Admin / Student Affairs uploads/updates any student's official photo.
     */
    public function updateStudent(Request $request, Student $student): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManageStudentPhotos($user), 403);

        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'allow_off_white_override' => ['nullable', 'boolean'],
        ]);

        $allowOverride = $this->canUseOffWhiteOverride($user)
            && (bool) ($validated['allow_off_white_override'] ?? false);

        $path = $this->validator->validateAndStore(
            $request->file('photo'),
            'students',
            $allowOverride,
            $student->photo_path ?: $student->profile_photo_path,
        );

        $student->update([
            'photo_path' => $path,
            'profile_photo_path' => $path,
            'updated_by' => $user->id,
        ]);

        if ($student->user_id !== null) {
            User::query()->where('id', $student->user_id)->update(['avatar_path' => $path]);
        }

        return back()->with('success', __('Student official photo updated successfully.'));
    }

    public function destroyStudent(Request $request, Student $student): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManageStudentPhotos($user), 403);

        $this->validator->deleteStored($student->photo_path ?: $student->profile_photo_path);

        $student->update([
            'photo_path' => null,
            'profile_photo_path' => null,
            'updated_by' => $user->id,
        ]);

        if ($student->user_id !== null) {
            User::query()->where('id', $student->user_id)->update(['avatar_path' => null]);
        }

        return back()->with('success', __('Student photo removed.'));
    }

    /**
     * Admin / HR uploads/updates any staff or teacher's official photo.
     */
    public function updateStaff(Request $request, StaffProfile $staffProfile): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(
            $user->isSchoolAdministrator()
            || $user->can('staff.update')
            || $user->can('teachers.update'),
            403,
        );

        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'allow_off_white_override' => ['nullable', 'boolean'],
        ]);

        $allowOverride = $this->canUseOffWhiteOverride($user)
            && (bool) ($validated['allow_off_white_override'] ?? false);

        $path = $this->validator->validateAndStore(
            $request->file('photo'),
            'staff',
            $allowOverride,
            $staffProfile->photo_path,
        );

        $staffProfile->update(['photo_path' => $path]);

        if ($staffProfile->user_id !== null) {
            User::query()->where('id', $staffProfile->user_id)->update(['avatar_path' => $path]);
        }

        return back()->with('success', __('Staff official photo updated successfully.'));
    }

    public function destroyStaff(Request $request, StaffProfile $staffProfile): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(
            $user->isSchoolAdministrator()
            || $user->can('staff.update')
            || $user->can('teachers.update'),
            403,
        );

        $this->validator->deleteStored($staffProfile->photo_path);
        $staffProfile->update(['photo_path' => null]);

        if ($staffProfile->user_id !== null) {
            User::query()->where('id', $staffProfile->user_id)->update(['avatar_path' => null]);
        }

        return back()->with('success', __('Staff photo removed.'));
    }

    private function isPureStudent(User $user): bool
    {
        if ($user->isSchoolAdministrator()) {
            return false;
        }

        if ($user->hasRole('Student') && ! $user->hasAnyRole(['Parent', 'Teacher', 'Principal', 'Vice Principal', 'Branch Manager', 'Student Affairs Officer', 'Accountant', 'Finance Manager'])) {
            return true;
        }

        return $user->can('portal.student.access')
            && ! $user->can('portal.parent.access')
            && ! $user->can('teacher_portal.access')
            && ! $user->can('staff_self_service.access');
    }

    private function canManageStudentPhotos(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('students.update')
            || $user->can('students.profile.edit')
            || $user->can('student_affairs.view');
    }

    private function canUseOffWhiteOverride(User $user): bool
    {
        return $user->isSchoolAdministrator()
            || $user->can('students.profile.edit')
            || $user->can('student_affairs.view')
            || $user->can('staff.update');
    }
}
