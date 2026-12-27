<?php

declare(strict_types=1);

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SystemAuditLog;
use App\Models\User;
use App\Modules\Auth\Contracts\BranchContext;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\StudentTrashService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

final class StudentTrashController extends Controller
{
    public function __construct(
        private readonly StudentTrashService $trashService,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $perPage = max(1, min((int) $request->integer('per_page', 25), 100));
        $search = trim((string) $request->query('search', ''));
        $activeBranchId = $this->branchContext->activeBranchId();

        $query = Student::onlyTrashed()
            ->with([
                'deleter' => static fn ($q) => $q->withTrashed()->select(['id', 'name', 'avatar_path']),
                'enrollments' => static fn ($q) => $q->with('gradeLevel:id,name_en,name_ar')->latest('id'),
            ]);

        if ($activeBranchId !== null) {
            $query->whereHas('enrollments', static fn (Builder $q) => $q->where('branch_id', $activeBranchId));
        }

        if ($search !== '') {
            $query->where(static function (Builder $q) use ($search): void {
                $like = "%{$search}%";
                $q->where('student_number', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('father_full_name', 'like', $like)
                    ->orWhere('first_name_en', 'like', $like)
                    ->orWhere('last_name_en', 'like', $like)
                    ->orWhere('first_name_ar', 'like', $like)
                    ->orWhere('last_name_ar', 'like', $like);
            });
        }

        $paginator = $query
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(static function (Student $s): array {
            $enr = $s->enrollments->first();

            return [
                'id' => $s->id,
                'student_number' => $s->student_number ?? '—',
                'name_en' => $s->fullName('en'),
                'name_ar' => $s->fullName('ar'),
                'avatar_url' => $s->avatar_thumb_url ?? $s->avatar_url,
                'last_grade_en' => $enr?->gradeLevel?->name_en ?? '—',
                'last_grade_ar' => $enr?->gradeLevel?->name_ar ?? '—',
                'deletion_reason' => $s->deletion_reason,
                'deleted_at' => $s->deleted_at?->toIso8601String(),
                'deleted_by' => $s->deleter !== null ? [
                    'id' => $s->deleter->id,
                    'name' => $s->deleter->name,
                    'avatar_url' => $s->deleter->avatar_thumb_url ?? $s->deleter->avatar_url,
                ] : null,
            ];
        });

        return Inertia::render('students/trash', [
            'students' => $paginator,
            'filters' => ['search' => $search],
            'can' => [
                'restore' => $actor->can('students.trash.restore') || $actor->isSchoolAdministrator(),
                'force_delete' => $actor->can('students.trash.force_delete') || $actor->isSchoolAdministrator(),
            ],
        ]);
    }

    public function destroy(Request $request, Student $student): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $reason = $request->filled('reason') ? trim((string) $request->string('reason')) : null;

        $this->trashService->softDeleteStudent($student, $actor->id, $reason);

        return redirect()->route('students.index')->with('success', __('Student moved to Trash and access updated.'));
    }

    public function restore(Request $request, int $student): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->trashService->restoreStudent($student, $actor->id);

        return back()->with('success', __('Student restored cleanly from Trash.'));
    }

    public function forceDelete(Request $request, int $student): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $target = Student::onlyTrashed()->findOrFail($student);

        try {
            DB::transaction(static function () use ($target, $actor, $request): void {
                if (Schema::hasTable('system_audit_logs')) {
                    SystemAuditLog::query()->create([
                        'branch_id' => $target->branch_id ?? null,
                        'actor_id' => $actor->id,
                        'action' => 'force_deleted',
                        'auditable_type' => Student::class,
                        'auditable_id' => $target->id,
                        'entity_label' => trim($target->fullName('en').' ('.($target->student_number ?? "#{$target->id}").')'),
                        'old_values' => [
                            'student_number' => $target->student_number,
                            'name_en' => $target->fullName('en'),
                            'name_ar' => $target->fullName('ar'),
                            'deletion_reason' => $target->deletion_reason,
                        ],
                        'new_values' => null,
                        'ip_address' => $request->ip(),
                        'created_at' => now(),
                    ]);
                }

                $target->forceDelete();
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($sqlState === '23000' || str_contains(strtolower($e->getMessage()), 'constraint')) {
                return back()->with(
                    'error',
                    $actor->preferred_locale?->value === 'ar'
                        ? 'لا يمكن الحذف النهائي لهذا الطالب لارتباطه بسجلات مالية أو أكاديمية محمية في النظام.'
                        : 'This student cannot be permanently deleted because they are linked to protected financial or historical academic records.'
                );
            }

            throw $e;
        }

        return back()->with('success', __('Student permanently deleted from the system.'));
    }
}
