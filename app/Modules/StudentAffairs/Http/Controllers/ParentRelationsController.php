<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Staff\Models\StaffProfile;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\ParentMeeting;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Notifications\ParentSummonsNotification;
use App\Modules\StudentAffairs\Services\ParentSummonsWorkflowService;
use App\Modules\StudentAffairs\Services\StudentAffairsService;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentGuardian;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ParentRelationsController extends Controller
{
    public function __construct(
        private readonly StudentAffairsService $affairs,
        private readonly ParentSummonsWorkflowService $workflow,
    ) {}

    public function indexSummons(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $summons = ParentSummons::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'guardians:id,first_name_en,last_name_en,first_name_ar,last_name_ar,primary_phone',
            ])
            ->orderByDesc('scheduled_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/summons', [
            'summons' => $summons,
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'guardians' => Guardian::query()->orderBy('first_name_en')->limit(200)->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar', 'primary_phone']),
            'statuses' => SummonsStatus::values(),
        ]);
    }

    public function storeSummons(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'guardian_ids' => ['required', 'array', 'min:1'],
            'guardian_ids.*' => ['integer', 'exists:guardians,id'],
            'summons_reason' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'instructions_to_guardian' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'scheduled_date' => ['required', 'date'],
            'scheduled_time' => ['required', 'string', 'max:16'],
            'location' => ['required', 'string', 'max:191'],
            'contact_method' => ['required', 'string', 'max:64'],
        ]);

        // Validate appointment date against Phase 05 working days & published holidays
        $this->workflow->validateAppointmentDate($validated['scheduled_date']);

        // Respect Phase 08 guardian communication permissions
        $eligibleGuardianIds = StudentGuardian::query()
            ->where('student_id', (int) $validated['student_id'])
            ->whereIn('guardian_id', $validated['guardian_ids'])
            ->whereNull('effective_to')
            ->where('can_receive_school_communications', true)
            ->pluck('guardian_id')
            ->all();

        if ($eligibleGuardianIds === []) {
            return back()->withErrors([
                'guardian_ids' => __('Selected guardian(s) are not linked to this student with communication permission.'),
            ]);
        }

        DB::transaction(function () use ($validated, $eligibleGuardianIds, $actor): void {
            $summons = ParentSummons::query()->create([
                'summons_number' => $this->affairs->nextSummonsNumber(),
                'student_id' => (int) $validated['student_id'],
                'summons_reason' => $validated['summons_reason'],
                'description' => $validated['description'] ?? null,
                'instructions_to_guardian' => $validated['instructions_to_guardian'] ?? null,
                'internal_notes' => $validated['internal_notes'] ?? null,
                'priority' => $validated['priority'] ?? 'normal',
                'requested_by' => $actor->id,
                'scheduled_date' => $validated['scheduled_date'],
                'scheduled_time' => $validated['scheduled_time'],
                'location' => $validated['location'],
                'issued_by' => $actor->id,
                'contact_method' => $validated['contact_method'],
                'delivery_status' => 'pending',
                'summons_status' => SummonsStatus::Scheduled,
            ]);

            $attach = [];
            foreach ($eligibleGuardianIds as $gid) {
                $attach[(int) $gid] = [
                    'delivery_method' => $validated['contact_method'],
                    'delivery_status' => 'pending',
                    'attendance_status' => 'pending',
                ];
            }
            $summons->guardians()->attach($attach);

            // Dispatch in-app database notification to linked guardians with user accounts
            $guardianUserIds = Guardian::query()
                ->whereIn('id', $eligibleGuardianIds)
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->unique()
                ->values();

            if ($guardianUserIds->isNotEmpty()) {
                $users = User::query()->whereIn('id', $guardianUserIds)->get();
                foreach ($users as $guardianUser) {
                    $guardianUser->notify(new ParentSummonsNotification($summons));
                }
            }
        });

        return back()->with('success', __('Parent summons scheduled successfully.'));
    }

    public function updateSummonsStatus(Request $request, ParentSummons $summons): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'summons_status' => ['required', Rule::in(SummonsStatus::values())],
            'reason' => ['nullable', 'string', 'max:500'],
            'closure_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->workflow->transition(
            $summons,
            SummonsStatus::from($validated['summons_status']),
            $actor,
            $validated['reason'] ?? null,
            $validated['closure_note'] ?? null,
        );

        return back()->with('success', __('Parent summons updated.'));
    }

    public function indexMeetings(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $meetings = ParentMeeting::query()
            ->whereIn('student_id', $visibleStudentIds)
            ->with([
                'student:id,student_number,first_name_en,last_name_en,first_name_ar,last_name_ar',
                'guardian:id,first_name_en,last_name_en,first_name_ar,last_name_ar,primary_phone',
                'summons:id,summons_number',
                'organizer:id,first_name_en,last_name_en,first_name_ar,last_name_ar',
            ])
            ->orderByDesc('meeting_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/meetings', [
            'meetings' => $meetings,
            'students' => Student::query()->visibleTo($actor)->orderByDesc('id')->limit(200)->get(['id', 'student_number', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'guardians' => Guardian::query()->orderBy('first_name_en')->limit(200)->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
            'staffList' => StaffProfile::query()->where('status', 'active')->orderBy('first_name_en')->limit(200)->get(['id', 'first_name_en', 'last_name_en', 'first_name_ar', 'last_name_ar']),
        ]);
    }

    public function storeMeeting(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'guardian_id' => ['required', 'integer', 'exists:guardians,id'],
            'related_summons_id' => ['nullable', 'integer', 'exists:parent_summons,id'],
            'meeting_date' => ['required', 'date'],
            'meeting_time' => ['required', 'string', 'max:16'],
            'meeting_location' => ['required', 'string', 'max:191'],
            'organizer_staff_id' => ['nullable', 'integer', 'exists:staff_profiles,id'],
            'meeting_purpose' => ['required', 'string', 'max:255'],
            'discussion_summary' => ['nullable', 'string', 'max:3000'],
            'agreed_actions' => ['nullable', 'string', 'max:3000'],
            'follow_up_date' => ['nullable', 'date'],
        ]);

        ParentMeeting::query()->create([
            ...$validated,
            'meeting_number' => $this->affairs->nextMeetingNumber(),
            'status' => 'scheduled',
            'created_by' => $actor->id,
        ]);

        return back()->with('success', __('Parent meeting scheduled successfully.'));
    }

    public function closeMeeting(Request $request, ParentMeeting $meeting): RedirectResponse
    {
        $validated = $request->validate([
            'discussion_summary' => ['required', 'string', 'max:3000'],
            'agreed_actions' => ['nullable', 'string', 'max:3000'],
        ]);

        $meeting->update([
            'discussion_summary' => $validated['discussion_summary'],
            'agreed_actions' => $validated['agreed_actions'] ?? $meeting->agreed_actions,
            'status' => 'closed',
        ]);

        return back()->with('success', __('Parent meeting closed and minutes saved.'));
    }

    public function summonsPdf(ParentSummons $summons): \Illuminate\Http\Response
    {
        $summons->load(['student']);

        return app(ChromiumPdfService::class)->downloadView(
            'pdf.parent-summons',
            [
                'title' => app()->getLocale() === 'ar' ? 'خطاب استدعاء ولي أمر' : 'Parent Summons Letter',
                'summons' => $summons,
            ],
            "summons-{$summons->summons_number}.pdf",
        );
    }

    public function meetingMinutesPdf(ParentMeeting $meeting): \Illuminate\Http\Response
    {
        $meeting->load(['student', 'guardian']);

        return app(ChromiumPdfService::class)->downloadView(
            'pdf.meeting-minutes',
            [
                'title' => app()->getLocale() === 'ar' ? 'محضر اجتماع ولي أمر' : 'Parent Meeting Minutes',
                'meeting' => $meeting,
            ],
            "meeting-minutes-{$meeting->id}.pdf",
        );
    }
}
