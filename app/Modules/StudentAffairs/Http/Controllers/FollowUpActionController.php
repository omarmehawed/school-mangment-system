<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\StudentAffairs\Models\FollowUpAction;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class FollowUpActionController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $scope = (string) $request->query('scope', 'all');
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $actions = FollowUpAction::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->when($scope === 'mine', static fn ($q) => $q->where('assigned_to_user_id', $actor->id))
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'assignee:id,name,username',
            ])
            ->orderByRaw("CASE WHEN status IN ('open', 'in_progress') THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->paginate(15)
            ->withQueryString()
            ->through(static function (FollowUpAction $a): array {
                return [
                    ...$a->toArray(),
                    'is_overdue' => $a->isOverdue(),
                ];
            });

        return Inertia::render('student-affairs/follow-ups', [
            'actions' => $actions,
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'users' => User::query()->orderBy('name')->limit(200)->get(['id', 'name', 'username']),
            'scope' => $scope,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'related_type' => ['nullable', Rule::in(['incident', 'summons', 'meeting', 'decision', 'request', 'case'])],
            'related_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assigned_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
        ]);

        FollowUpAction::query()->create([
            ...$validated,
            'assigned_to_user_id' => $validated['assigned_to_user_id'] ?? $actor->id,
            'status' => 'open',
            'created_by' => $actor->id,
        ]);

        return back()->with('success', __('Follow-up action created successfully.'));
    }

    public function complete(Request $request, FollowUpAction $followUp): RedirectResponse
    {
        $validated = $request->validate([
            'completion_note' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $followUp->update([
            'status' => 'completed',
            'completed_at' => now(),
            'completion_note' => $validated['completion_note'],
        ]);

        return back()->with('success', __('Follow-up action marked completed.'));
    }
}
