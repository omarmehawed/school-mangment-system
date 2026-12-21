<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\StudentAffairs\Enums\CaseStatus;
use App\Modules\StudentAffairs\Enums\CertificateStatus;
use App\Modules\StudentAffairs\Enums\DisciplinaryStatus;
use App\Modules\StudentAffairs\Enums\IncidentStatus;
use App\Modules\StudentAffairs\Enums\RequestStatus;
use App\Modules\StudentAffairs\Enums\SummonsStatus;
use App\Modules\StudentAffairs\Models\BehavioralIncident;
use App\Modules\StudentAffairs\Models\DisciplinaryAction;
use App\Modules\StudentAffairs\Models\ParentMeeting;
use App\Modules\StudentAffairs\Models\ParentSummons;
use App\Modules\StudentAffairs\Models\StudentAffairsCase;
use App\Modules\StudentAffairs\Models\StudentCertificate;
use App\Modules\StudentAffairs\Models\StudentRequest;
use App\Modules\StudentAffairs\Models\StudentTransferCase;
use App\Modules\StudentAffairs\Models\StudentWithdrawalCase;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class StudentAffairsDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $visibleStudentIds = Student::query()->visibleTo($actor)->pluck('id');

        $metrics = [
            'total_students' => $visibleStudentIds->count(),
            'active_students' => Student::query()->whereIn('id', $visibleStudentIds)->where('status', StudentStatus::Active->value)->count(),
            'open_cases' => StudentAffairsCase::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->whereNotIn('status', [CaseStatus::Closed->value, CaseStatus::Cancelled->value])
                ->count(),
            'unresolved_incidents' => BehavioralIncident::query()
                ->whereHas('students', static fn ($q) => $q->whereIn('students.id', $visibleStudentIds))
                ->whereNotIn('status', [IncidentStatus::Closed->value, IncidentStatus::Dismissed->value])
                ->count(),
            'pending_discipline' => DisciplinaryAction::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->whereIn('status', [DisciplinaryStatus::Proposed->value, DisciplinaryStatus::PendingApproval->value, DisciplinaryStatus::Appealed->value])
                ->count(),
            'pending_summons' => ParentSummons::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->whereNotIn('summons_status', [SummonsStatus::Closed->value, SummonsStatus::Cancelled->value, SummonsStatus::Attended->value])
                ->count(),
            'upcoming_meetings' => ParentMeeting::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->where('status', 'scheduled')
                ->whereDate('meeting_date', '>=', now()->toDateString())
                ->count(),
            'pending_requests' => StudentRequest::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->whereNotIn('status', [RequestStatus::Completed->value, RequestStatus::Rejected->value, RequestStatus::Cancelled->value])
                ->count(),
            'issued_certificates' => StudentCertificate::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->where('status', CertificateStatus::Issued->value)
                ->count(),
            'pending_transfers' => StudentTransferCase::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->whereNotIn('administrative_status', ['executed', 'closed', 'rejected'])
                ->count(),
            'pending_withdrawals' => StudentWithdrawalCase::query()
                ->whereIn('student_id', $visibleStudentIds)
                ->whereNotIn('administrative_status', ['completed', 'cancelled'])
                ->count(),
        ];

        return Inertia::render('student-affairs/dashboard', [
            'metrics' => $metrics,
        ]);
    }
}
