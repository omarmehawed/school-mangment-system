<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AdminAnnouncement;
use App\Models\User;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\SchoolClass;
use App\Modules\Core\Services\ReferenceDataCacheService;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentGuardian;
use App\Notifications\SystemInAppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

final class NotificationCenterController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('search', ''));
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        // Cursor-paginated chronological stream (zero expensive COUNT(*), deterministic tie-breaker)
        $cursorPage = $user->notifications()
            ->select(['id', 'type', 'notifiable_type', 'notifiable_id', 'data', 'read_at', 'created_at'])
            ->when($category !== '' && $category !== 'all', static fn ($q) => $q->where('data', 'like', '%"category":"'.str_replace(['%', '_'], '', $category).'"%'))
            ->when($search !== '', static fn ($q) => $q->where('data', 'like', '%'.str_replace(['%', '_'], '', $search).'%'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();

        $notifications = collect($cursorPage->items())
            ->map(static function (DatabaseNotification $n): array {
                /** @var array<string, mixed> $data */
                $data = is_array($n->data) ? $n->data : [];

                return [
                    'id' => $n->id,
                    'title_en' => (string) ($data['title_en'] ?? $data['title'] ?? 'Notification'),
                    'title_ar' => (string) ($data['title_ar'] ?? $data['title_en'] ?? $data['title'] ?? 'إشعار'),
                    'body_en' => (string) ($data['body_en'] ?? $data['message'] ?? ''),
                    'body_ar' => (string) ($data['body_ar'] ?? $data['body_en'] ?? $data['message'] ?? ''),
                    'category' => (string) ($data['category'] ?? 'general'),
                    'priority' => (string) ($data['priority'] ?? 'normal'),
                    'action_url' => isset($data['action_url']) ? (string) $data['action_url'] : null,
                    'read_at' => $n->read_at?->toIso8601String(),
                    'created_at' => $n->created_at?->toIso8601String(),
                ];
            })
            ->values();

        return Inertia::render('notifications/index', [
            'notifications' => $notifications,
            'pagination' => [
                'next_cursor' => $cursorPage->nextCursor()?->encode(),
                'prev_cursor' => $cursorPage->previousCursor()?->encode(),
                'next_page_url' => $cursorPage->nextPageUrl(),
                'prev_page_url' => $cursorPage->previousPageUrl(),
                'per_page' => $perPage,
            ],
            'unreadCount' => $user->unreadNotifications()->count(),
            'filters' => [
                'category' => $category ?: 'all',
                'search' => $search,
            ],
        ]);
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $notification = $user->notifications()->where('id', $id)->first();
        if ($notification !== null && $notification->read_at === null) {
            $notification->markAsRead();
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->unreadNotifications->markAsRead();

        return back()->with('success', __('All notifications marked as read.'));
    }

    public function announcementsIndex(Request $request): Response
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));
        $announcements = AdminAnnouncement::query()
            ->with('publisher:id,name,avatar_path')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($perPage)
            ->get();

        $refCache = app(ReferenceDataCacheService::class);

        return Inertia::render('admin/announcements/index', [
            'announcements' => $announcements,
            'options' => [
                'branches' => $refCache->activeBranches(),
                'grades' => $refCache->gradeLevels(),
                'classes' => SchoolClass::query()->where('status', 'active')->orderBy('name_en')->get(['id', 'grade_level_id', 'name_en', 'name_ar']),
            ],
        ]);
    }

    public function publishAnnouncement(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'title_en' => ['nullable', 'string', 'max:200', 'required_without:title_ar'],
            'title_ar' => ['nullable', 'string', 'max:200', 'required_without:title_en'],
            'body_en' => ['nullable', 'string', 'max:4000', 'required_without:body_ar'],
            'body_ar' => ['nullable', 'string', 'max:4000', 'required_without:body_en'],
            'priority' => ['required', 'in:normal,important,urgent'],
            'target_scope' => ['required', 'in:everyone,branch,grade_class,parents,students,staff'],
            'target_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'target_grade_level_id' => ['nullable', 'integer', 'exists:grade_levels,id'],
            'target_school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ]);

        $titleEn = trim((string) ($validated['title_en'] ?? '')) ?: trim((string) $validated['title_ar']);
        $titleAr = trim((string) ($validated['title_ar'] ?? '')) ?: $titleEn;
        $bodyEn = trim((string) ($validated['body_en'] ?? '')) ?: trim((string) $validated['body_ar']);
        $bodyAr = trim((string) ($validated['body_ar'] ?? '')) ?: $bodyEn;

        $recipients = $this->resolveRecipients($validated);

        $announcement = AdminAnnouncement::query()->create([
            'title_en' => $titleEn,
            'title_ar' => $titleAr,
            'body_en' => $bodyEn,
            'body_ar' => $bodyAr,
            'priority' => $validated['priority'],
            'target_scope' => $validated['target_scope'],
            'target_branch_id' => $validated['target_branch_id'] ?? null,
            'target_grade_level_id' => $validated['target_grade_level_id'] ?? null,
            'target_school_class_id' => $validated['target_school_class_id'] ?? null,
            'recipients_count' => $recipients->count(),
            'published_by' => $actor->id,
            'published_at' => now(),
        ]);

        $notification = new SystemInAppNotification(
            titleEn: $titleEn,
            titleAr: $titleAr,
            bodyEn: $bodyEn,
            bodyAr: $bodyAr,
            category: 'announcement',
            priority: $validated['priority'],
            actionUrl: '/notifications',
            meta: ['announcement_id' => $announcement->id],
        );

        foreach ($recipients as $recipient) {
            $recipient->notify($notification);
        }

        return back()->with('success', __('Announcement published to :count recipient(s).', ['count' => $recipients->count()]));
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return Collection<int, User>
     */
    private function resolveRecipients(array $validated): Collection
    {
        $scope = (string) $validated['target_scope'];

        if ($scope === 'everyone') {
            return User::query()->where('status', 'active')->get();
        }

        if ($scope === 'parents') {
            return User::query()->whereHas('roles', static fn ($q) => $q->where('name', 'Parent'))->get();
        }

        if ($scope === 'students') {
            return User::query()->whereHas('roles', static fn ($q) => $q->where('name', 'Student'))->get();
        }

        if ($scope === 'staff') {
            return User::query()->whereHas('roles', static fn ($q) => $q->whereNotIn('name', ['Student', 'Parent']))->get();
        }

        // Branch or Grade/Class targeting -> resolve enrolled students + their linked guardians
        $studentIds = StudentEnrollment::query()
            ->where('enrollment_status', EnrollmentStatus::Active->value)
            ->when($scope === 'branch' && ! empty($validated['target_branch_id']), static fn ($q) => $q->where('branch_id', (int) $validated['target_branch_id']))
            ->when($scope === 'grade_class' && ! empty($validated['target_grade_level_id']), static fn ($q) => $q->where('grade_level_id', (int) $validated['target_grade_level_id']))
            ->when($scope === 'grade_class' && ! empty($validated['target_school_class_id']), static fn ($q) => $q->where('school_class_id', (int) $validated['target_school_class_id']))
            ->pluck('student_id')
            ->unique();

        $studentUserIds = Student::query()->whereIn('id', $studentIds)->whereNotNull('user_id')->pluck('user_id');
        $guardianIds = StudentGuardian::query()->whereIn('student_id', $studentIds)->pluck('guardian_id');
        $guardianUserIds = Guardian::query()->whereIn('id', $guardianIds)->whereNotNull('user_id')->pluck('user_id');

        $allIds = $studentUserIds->merge($guardianUserIds)->unique()->values();

        return User::query()->whereIn('id', $allIds)->get();
    }
}
