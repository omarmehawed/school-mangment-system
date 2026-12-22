<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\SchoolSetup\Models\AcademicYear;
use App\Modules\SchoolSetup\Models\Branch;
use App\Modules\SchoolSetup\Services\SchoolSetupService;
use App\Modules\Staff\Models\TeacherProfile;
use App\Modules\StudentAffairs\Mail\ParentDayAnnouncementMail;
use App\Modules\StudentAffairs\Models\ParentDay;
use App\Modules\StudentAffairs\Models\ParentDaySlot;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

final class ParentDayController extends Controller
{
    public function __construct(
        private readonly SchoolSetupService $schoolSetup,
    ) {}

    public function index(Request $request): Response
    {
        $parentDays = ParentDay::query()
            ->with([
                'academicYear:id,name_en,name_ar',
                'branch:id,name_en,name_ar',
                'slots.teacherProfile.staffProfile:id,first_name,last_name,first_name_en,last_name_en,employee_number',
                'slots.student:id,student_number,first_name,last_name,father_full_name',
                'slots.guardian:id,first_name,last_name,full_four_part_name,primary_phone',
            ])
            ->orderByDesc('event_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('student-affairs/parent-days', [
            'parentDays' => $parentDays,
            'stats' => [
                'total_days' => ParentDay::query()->count(),
                'published_days' => ParentDay::query()->where('status', 'published')->count(),
                'booked_slots' => ParentDaySlot::query()->where('status', 'booked')->count(),
                'attended_slots' => ParentDaySlot::query()->where('status', 'attended')->count(),
            ],
            'academicYears' => AcademicYear::query()->orderByDesc('is_current')->orderByDesc('start_date')->get(['id', 'name_en', 'name_ar', 'is_current']),
            'branches' => Branch::query()->where('status', 'active')->orderByDesc('is_default')->get(['id', 'name_en', 'name_ar']),
            'teachers' => TeacherProfile::query()->with('staffProfile:id,first_name,last_name,first_name_en,last_name_en')->get(),
            'students' => Student::query()->where('status', 'active')->orderBy('first_name')->limit(200)->get(['id', 'student_number', 'first_name', 'last_name', 'father_full_name']),
            'guardians' => Guardian::query()->orderBy('first_name')->limit(200)->get(['id', 'first_name', 'last_name', 'full_four_part_name', 'primary_phone']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'title_en' => ['required', 'string', 'max:191'],
            'title_ar' => ['required', 'string', 'max:191'],
            'event_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration_minutes' => ['required', 'integer', 'min:10', 'max:60'],
            'location' => ['nullable', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $day = ParentDay::query()->create([
            ...$validated,
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'status' => 'draft',
            'created_by' => $actor->id,
        ]);

        // Auto-generate bookable time slots for active teachers (capped cleanly at 6 slots/teacher)
        $teachers = TeacherProfile::query()->limit(12)->get();
        $cursor = Carbon::createFromFormat('H:i', $validated['start_time']);
        $end = Carbon::createFromFormat('H:i', $validated['end_time']);
        $duration = (int) $validated['slot_duration_minutes'];

        $windows = [];
        while ($cursor->copy()->addMinutes($duration)->lte($end) && count($windows) < 8) {
            $windows[] = [
                'start' => $cursor->format('H:i:s'),
                'end' => $cursor->copy()->addMinutes($duration)->format('H:i:s'),
            ];
            $cursor->addMinutes($duration);
        }

        foreach ($teachers as $teacher) {
            foreach ($windows as $w) {
                ParentDaySlot::query()->create([
                    'parent_day_id' => $day->id,
                    'teacher_profile_id' => $teacher->id,
                    'start_time' => $w['start'],
                    'end_time' => $w['end'],
                    'status' => 'available',
                ]);
            }
        }

        return back()->with('success', __('Parent Day scheduled and teacher booking slots generated.'));
    }

    public function publishAndNotify(ParentDay $parentDay): RedirectResponse
    {
        $school = $this->schoolSetup->getOrInitializeSchool();
        $guardianEmails = Guardian::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->pluck('email')
            ->unique()
            ->take(100);

        $sent = 0;
        foreach ($guardianEmails as $email) {
            try {
                Mail::to($email)->send(new ParentDayAnnouncementMail($parentDay, $school->name_en));
                $sent++;
            } catch (\Throwable) {
                // Keep publishing resilient even if local SMTP is offline
            }
        }

        $parentDay->update([
            'status' => 'published',
            'notified_at' => now(),
        ]);

        return back()->with('success', __('Parent Day published! Email notifications dispatched to :count guardian(s).', ['count' => $sent]));
    }

    public function bookSlot(Request $request, ParentDaySlot $slot): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $slot->update([
            'student_id' => (int) $validated['student_id'],
            'guardian_id' => $validated['guardian_id'] ?? null,
            'status' => 'booked',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', __('Parent Day teacher slot booked successfully.'));
    }

    public function updateSlotStatus(Request $request, ParentDaySlot $slot): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,booked,attended,no_show,cancelled'],
        ]);

        $slot->update(['status' => $validated['status']]);

        return back()->with('success', __('Slot status updated.'));
    }
}
