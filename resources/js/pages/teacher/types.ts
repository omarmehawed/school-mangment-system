export type TeacherTab =
    | 'dashboard'
    | 'schedule'
    | 'classes'
    | 'students'
    | 'notes'
    | 'referrals'
    | 'requests'
    | 'profile';

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
};

export type TeacherSummary = {
    user_id: number;
    name: string;
    email: string;
    employee_number: string | null;
    job_title: string | null;
    branch_name: string | null;
    teacher_code: string | null;
    department_name?: string | null;
    years_of_experience?: number | null;
    specialization: string | null;
    hire_date?: string | null;
    status?: string | null;
};

export type WorkspaceSummary = {
    today_sessions_count: number;
    assigned_subjects_count: number;
    assigned_classes_count: number;
    assigned_students_count: number;
    homework_awaiting_grading_count: number;
    quizzes_awaiting_grading_count?: number;
    upcoming_exams_count: number;
    pending_grade_entries_count: number;
    open_tasks_count?: number;
    open_requests_count: number;
    open_referrals_count: number;
    today_attendance_recorded_count?: number;
};

export type QuickLinkItem = {
    key: string;
    label: string;
    href: string;
};

export type ScheduleEntry = {
    id: number;
    day_of_week: number;
    period_id: number;
    period_name: string;
    start_time: string | null;
    end_time: string | null;
    school_class_id: number;
    class_name: string;
    grade_level_name: string;
    subject_id: number;
    subject_name: string;
    classroom_name: string | null;
    delivery_mode: string;
    is_current?: boolean;
    is_next?: boolean;
};

export type TodayAttendanceStatusItem = {
    school_class_id: number;
    class_name: string;
    subject_id: number;
    subject_name: string;
    session_id: number | null;
    status: string;
    recorded_count: number;
    total_students: number;
};

export type PendingHomeworkItem = {
    id: number;
    title: string;
    class_name: string;
    subject_name: string;
    due_at: string | null;
    submissions_count: number;
    awaiting_grading_count: number;
};

export type PendingQuizItem = {
    id: number;
    title: string;
    status: string;
    due_at: string | null;
    awaiting_grading_count: number;
};

export type TeacherTaskItem = {
    id: number;
    title: string;
    description: string | null;
    due_date: string | null;
    priority: string;
    status: string;
    related_class_id: number | null;
    related_class_name: string | null;
    related_subject_id: number | null;
    related_subject_name: string | null;
    branch_id: number | null;
    academic_year_id: number | null;
    created_at: string | null;
};

export type RecentNoteItem = {
    id: number;
    student_id: number;
    student_name: string;
    subject_name: string | null;
    category: string;
    content: string;
    note_date: string;
};

export type RecentReferralItem = {
    id: number;
    referral_number: string;
    student_id: number;
    student_name: string;
    target_department: string;
    priority: string;
    status: string;
    created_at: string | null;
};

export type AssignedClassSubject = {
    id: number;
    name: string;
    weekly_periods: number | null;
};

export type AssignedClassItem = {
    school_class_id: number;
    class_name: string;
    grade_level_name: string;
    branch_name: string;
    academic_year_name?: string | null;
    student_count: number;
    attendance_sessions_count: number;
    homework_count: number;
    lesson_progress_count: number;
    subjects: AssignedClassSubject[];
};

export type StudentRosterItem = {
    id: number;
    student_number: string | null;
    full_name: string;
    school_class_id: number;
    class_name: string;
    grade_level_name: string;
    branch_name: string;
    enrollment_status: string;
};

export type StudentOptionItem = {
    id: number;
    student_number: string | null;
    full_name: string;
    school_class_id: number;
};

export type ScopedStudentProfile = {
    student: {
        id: number;
        student_number: string | null;
        full_name: string;
        gender: string | null;
        status: string;
        school_class_id: number | null;
        class_name: string | null;
        grade_level_name: string | null;
        branch_name: string | null;
    };
    subjects_taught: Array<{
        id: number;
        name: string;
        code: string | null;
    }>;
    grades: Array<{
        id: number;
        subject_id: number;
        subject_name: string;
        score: number | null;
        max_score: number | null;
        status: string;
        source_type: string;
    }>;
    homework: Array<{
        id: number;
        homework_id: number;
        homework_title: string;
        subject_name: string;
        status: string;
        earned_score: number | null;
        max_score: number | null;
        is_late: boolean;
        submitted_at: string | null;
    }>;
    attendance: Array<{
        id: number;
        session_date: string | null;
        subject_name: string | null;
        recorded_status: string;
        effective_status: string | null;
        delay_minutes: number | null;
    }>;
    notes: Array<{
        id: number;
        category: string;
        visibility: string;
        content: string;
        note_date: string;
        subject_name: string | null;
        is_own: boolean;
    }>;
    referrals: Array<{
        id: number;
        referral_number: string;
        target_department: string;
        priority: string;
        status: string;
        reason: string;
        decision_note: string | null;
        created_at: string | null;
    }>;
};

export type TeacherNoteItem = {
    id: number;
    student_id: number;
    student_name: string;
    subject_name: string | null;
    class_name: string | null;
    category: string;
    visibility: string;
    content: string;
    note_date: string;
};

export type StudentReferralItem = {
    id: number;
    referral_number: string;
    student_id: number;
    student_name: string;
    subject_name: string | null;
    class_name: string | null;
    target_department: string;
    priority: string;
    status: string;
    reason: string;
    decision_note: string | null;
    created_at: string | null;
};

export type TeacherRequestAttachmentItem = {
    id: number;
    original_name: string;
    mime_type: string;
    file_size: number;
};

export type TeacherRequestItem = {
    id: number;
    request_number: string;
    category: string;
    title: string;
    description: string;
    priority: string;
    status: string;
    requested_date: string;
    branch_name: string | null;
    decision_note: string | null;
    can_cancel: boolean;
    attachments: TeacherRequestAttachmentItem[];
    reviews_count: number;
    created_at: string | null;
};

export type SubstitutionRequestItem = {
    id: number;
    request_number: string;
    title: string;
    description: string;
    priority: string;
    status: string;
    requested_date: string;
    branch_name: string | null;
    can_cancel: boolean;
};

export type UpcomingExamItem = {
    id: number;
    type: 'exam' | 'invigilation';
    code: string;
    title: string;
    subject_name: string;
    window_start_at: string | null;
    role?: string;
    status: string;
};

export type TeacherPreferences = {
    default_branch_id: number | null;
    calendar_view: 'day' | 'week';
    notification_digest: boolean;
};

export type OptionItem = {
    id: number;
    name: string;
};

export type WorkspaceOptions = {
    note_categories: string[];
    note_visibilities: string[];
    referral_targets: string[];
    referral_statuses: string[];
    request_categories: string[];
    request_statuses: string[];
    priorities: string[];
    task_priorities?: string[];
    task_statuses?: string[];
    question_types?: string[];
    question_difficulties?: string[];
    classes: OptionItem[];
    subjects: OptionItem[];
    branches: OptionItem[];
};

export type WorkspaceFilters = {
    search: string;
    school_class_id: number | null;
    category: string | null;
    status: string | null;
};

export type TeacherPortalPageProps = {
    active_tab: TeacherTab;
    filters: WorkspaceFilters;
    teacher: TeacherSummary;
    summary: WorkspaceSummary;
    quick_links: QuickLinkItem[];
    today_sessions: ScheduleEntry[];
    schedule: ScheduleEntry[];
    classes: AssignedClassItem[];
    students: Paginated<StudentRosterItem>;
    notes: Paginated<TeacherNoteItem>;
    referrals: Paginated<StudentReferralItem>;
    requests: Paginated<TeacherRequestItem>;
    upcoming_exams: UpcomingExamItem[];
    preferences: TeacherPreferences;
    options: WorkspaceOptions;
    selected_student_profile?: ScopedStudentProfile | null;
};

// Dedicated 18-Page Props

export type TeacherDashboardProps = {
    teacher: TeacherSummary;
    summary: WorkspaceSummary;
    today_sessions: ScheduleEntry[];
    current_lesson: ScheduleEntry | null;
    next_lesson: ScheduleEntry | null;
    today_attendance_status: TodayAttendanceStatusItem[];
    pending_homework: PendingHomeworkItem[];
    pending_quizzes: PendingQuizItem[];
    upcoming_exams: UpcomingExamItem[];
    open_tasks: TeacherTaskItem[];
    recent_notes: RecentNoteItem[];
    recent_referrals: RecentReferralItem[];
    classes: AssignedClassItem[];
    students: Paginated<StudentRosterItem>;
    quick_links: QuickLinkItem[];
    options: WorkspaceOptions;
};

export type CalendarEventItem = {
    id: string;
    source: 'timetable' | 'exam' | 'homework' | 'task';
    title: string;
    date: string | null;
    start_time: string | null;
    end_time: string | null;
    meta: Record<string, string | number | null | undefined>;
};

export type TeacherCalendarProps = {
    teacher: TeacherSummary;
    filters: {
        month: string;
        status: string | null;
        priority: string | null;
    };
    events: CalendarEventItem[];
    tasks: Paginated<TeacherTaskItem>;
    summary: {
        total_tasks: number;
        pending_tasks: number;
        in_progress_tasks: number;
        completed_tasks: number;
        overdue_tasks: number;
        upcoming_events_count: number;
    };
    options: WorkspaceOptions;
};

export type TeacherScheduleProps = {
    teacher: TeacherSummary;
    schedule: ScheduleEntry[];
    today_day_of_week: number;
    today_sessions: ScheduleEntry[];
    summary: {
        total_weekly_periods: number;
        today_sessions_count: number;
        assigned_classes_count: number;
        assigned_subjects_count: number;
    };
};

export type TeacherClassesProps = {
    teacher: TeacherSummary;
    classes: AssignedClassItem[];
    summary: {
        total_classes: number;
        total_students: number;
        total_subjects: number;
    };
};

export type TeacherStudentsProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        school_class_id: number | null;
    };
    students: Paginated<StudentRosterItem>;
    selected_student_profile: ScopedStudentProfile | null;
    options: WorkspaceOptions;
};

export type TeacherSubjectClassItem = {
    school_class_id: number;
    class_name: string;
    grade_level_name: string;
    branch_name: string;
    academic_year_name: string | null;
    weekly_periods: number | null;
    assignment_role: string;
};

export type TeacherSubjectItem = {
    subject_id: number;
    subject_name: string;
    subject_code: string | null;
    department_name: string | null;
    total_weekly_periods: number;
    lessons_count: number;
    homework_count: number;
    questions_count: number;
    resources_count: number;
    classes: TeacherSubjectClassItem[];
};

export type TeacherSubjectsProps = {
    teacher: TeacherSummary;
    subjects: TeacherSubjectItem[];
    summary: {
        total_subjects: number;
        total_weekly_periods: number;
        total_classes: number;
    };
};

export type AttendanceSessionItem = {
    id: number;
    session_date: string;
    session_type: string;
    status: string;
    school_class_id: number;
    class_name: string;
    grade_level_name: string;
    subject_id: number | null;
    subject_name: string | null;
    branch_name: string | null;
    records_count: number;
    present_count: number;
    absent_count: number;
    late_count: number;
    is_editable: boolean;
    notes: string | null;
};

export type TeacherAttendanceProps = {
    teacher: TeacherSummary;
    filters: {
        school_class_id: number | null;
        subject_id: number | null;
        status: string | null;
        date_from: string | null;
        date_to: string | null;
    };
    sessions: Paginated<AttendanceSessionItem>;
    today_sessions: TodayAttendanceStatusItem[];
    summary: {
        total_sessions: number;
        open_sessions: number;
        submitted_sessions: number;
        locked_sessions: number;
        today_recorded_count: number;
    };
    options: WorkspaceOptions;
};

export type LearningSpaceItem = {
    id: number;
    school_class_id: number;
    class_name: string;
    grade_level_name: string;
    subject_id: number;
    subject_name: string;
    content_set_id: number;
    content_set_title: string | null;
    status: string;
};

export type LearningUnitItem = {
    id: number;
    learning_content_set_id: number;
    title: string;
    description: string | null;
    status: string;
    display_order: number;
    subject_name: string | null;
    lessons_count: number;
};

export type LessonPublicationItem = {
    id: number;
    learning_space_id: number;
    class_name: string;
    status: string;
    published_at: string | null;
};

export type LessonItem = {
    id: number;
    title: string;
    summary: string | null;
    estimated_minutes: number | null;
    unit_id: number | null;
    unit_title: string | null;
    subject_name: string | null;
    resources_count: number;
    publications: LessonPublicationItem[];
};

export type TeacherLessonsProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        subject_id: number | null;
        school_class_id: number | null;
    };
    spaces: LearningSpaceItem[];
    units: LearningUnitItem[];
    lessons: Paginated<LessonItem>;
    summary: {
        total_spaces: number;
        total_units: number;
        total_lessons: number;
        published_count: number;
    };
    options: WorkspaceOptions;
};

export type LearningResourceItem = {
    id: number;
    title: string;
    description: string | null;
    category: string;
    type: string;
    external_url: string | null;
    original_name: string | null;
    mime_type: string | null;
    size_bytes: number | null;
    status: string;
    subject_id: number | null;
    subject_name: string | null;
    is_own: boolean;
    created_at: string | null;
};

export type TeacherResourcesProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        subject_id: number | null;
        type: string | null;
        category: string | null;
    };
    resources: Paginated<LearningResourceItem>;
    summary: {
        total_resources: number;
        own_resources_count: number;
    };
    options: WorkspaceOptions;
};

export type HomeworkItem = {
    id: number;
    title: string;
    school_class_id: number;
    class_name: string;
    subject_id: number;
    subject_name: string;
    lesson_title: string | null;
    submission_type: string;
    status: string;
    max_score: number | null;
    due_at: string | null;
    submissions_count: number;
    awaiting_grading_count: number;
    graded_count: number;
};

export type TeacherHomeworkProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        school_class_id: number | null;
        subject_id: number | null;
        status: string | null;
    };
    homework: Paginated<HomeworkItem>;
    summary: {
        total_homework: number;
        published_count: number;
        awaiting_grading_count: number;
    };
    options: WorkspaceOptions;
};

export type QuestionItem = {
    id: number;
    text: string;
    type: string;
    difficulty: string;
    default_points: number | null;
    status: string;
    subject_id: number | null;
    subject_name: string;
    unit_title: string | null;
    lesson_title: string | null;
    is_own: boolean;
};

export type TeacherQuestionBankProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        subject_id: number | null;
        type: string | null;
        difficulty: string | null;
    };
    questions: Paginated<QuestionItem>;
    summary: {
        total_questions: number;
        own_questions_count: number;
    };
    options: WorkspaceOptions;
};

export type QuizItem = {
    id: number;
    title: string;
    school_class_id: number | null;
    subject_id: number | null;
    status: string;
    max_score: number | null;
    time_limit_minutes: number | null;
    due_at: string | null;
};

export type TeacherQuizzesProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        school_class_id: number | null;
        subject_id: number | null;
        status: string | null;
    };
    quizzes: Paginated<QuizItem>;
    quizzes_module_ready: boolean;
    summary: {
        total_quizzes: number;
        published_count: number;
        awaiting_grading_count: number;
    };
    options: WorkspaceOptions;
};

export type ExaminationItem = {
    id: number;
    code: string;
    title: string;
    subject_id: number;
    subject_name: string;
    grade_level_name: string;
    exam_type_name: string | null;
    delivery_mode: string;
    status: string;
    grading_status: string;
    max_score: number | null;
    duration_minutes: number | null;
    window_start_at: string | null;
    window_end_at: string | null;
    participations_count: number;
    attempts_count: number;
};

export type InvigilationDutyItem = {
    id: number;
    exam_id: number;
    exam_code: string | null;
    exam_title: string | null;
    subject_name: string;
    role: string;
    window_start_at: string | null;
    window_end_at: string | null;
    status: string | null;
};

export type TeacherExaminationsProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        subject_id: number | null;
        status: string | null;
    };
    exams: Paginated<ExaminationItem>;
    invigilations: InvigilationDutyItem[];
    summary: {
        total_exams: number;
        upcoming_exams_count: number;
        invigilation_duties_count: number;
    };
    options: WorkspaceOptions;
};

export type GradebookScoreItem = {
    id: number;
    student_id: number;
    student_number: string | null;
    student_name: string;
    class_name: string;
    subject_id: number;
    subject_name: string;
    term_name: string | null;
    component_name: string | null;
    source_type: string;
    score: number | null;
    max_score: number | null;
    status: string;
};

export type GradebookReadinessItem = {
    school_class_id: number;
    class_name: string;
    subject_id: number;
    subject_name: string;
    total_students: number;
    draft_count: number;
    submitted_count: number;
    approved_count: number;
};

export type TeacherGradebookProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        school_class_id: number | null;
        subject_id: number | null;
        status: string | null;
    };
    scores: Paginated<GradebookScoreItem>;
    readiness: GradebookReadinessItem[];
    can_publish_final_results: boolean;
    summary: {
        total_scores: number;
        draft_count: number;
        submitted_count: number;
        approved_count: number;
    };
    options: WorkspaceOptions;
};

export type StudentProgressItem = {
    student_id: number;
    student_number: string | null;
    full_name: string;
    class_name: string;
    lessons_completed_count: number;
    homework_submitted_count: number;
    homework_avg_percent: number | null;
    assessment_avg_percent: number | null;
    attendance_rate_percent: number | null;
};

export type TeacherProgressProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        school_class_id: number | null;
        subject_id: number | null;
    };
    students: Paginated<StudentProgressItem>;
    summary: {
        total_students: number;
        avg_assessment_percent: number | null;
        total_lessons_completed: number;
        total_homework_submitted: number;
    };
    options: WorkspaceOptions;
};

export type TeacherNotesPageProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        category: string | null;
        status: string | null;
        tab: 'notes' | 'referrals';
    };
    notes: Paginated<TeacherNoteItem>;
    referrals: Paginated<StudentReferralItem>;
    students_options: StudentOptionItem[];
    summary: {
        total_notes: number;
        total_referrals: number;
        open_referrals_count: number;
    };
    options: WorkspaceOptions;
};

export type TeacherRequestsPageProps = {
    teacher: TeacherSummary;
    filters: {
        search: string;
        category: string | null;
        status: string | null;
    };
    requests: Paginated<TeacherRequestItem>;
    substitution_requests: SubstitutionRequestItem[];
    summary: {
        total_requests: number;
        open_requests_count: number;
        approved_requests_count: number;
        substitution_requests_count: number;
    };
    options: WorkspaceOptions;
};

export type TeachingAssignmentItem = {
    id: number;
    subject_id: number;
    subject_name: string;
    subject_code: string | null;
    school_class_id: number;
    class_name: string;
    grade_level_name: string;
    branch_name: string;
    academic_year_name: string | null;
    weekly_periods: number | null;
    assignment_role: string;
};

export type TeacherProfilePageProps = {
    teacher: TeacherSummary;
    assignments: TeachingAssignmentItem[];
    branches: OptionItem[];
    preferences: TeacherPreferences;
    options: WorkspaceOptions;
};

export function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export function priorityBadgeClass(priority: string): string {
    switch (priority) {
        case 'urgent':
            return 'border-transparent bg-red-100 text-red-700';
        case 'high':
            return 'border-transparent bg-amber-100 text-amber-800';
        case 'medium':
            return 'border-transparent bg-blue-100 text-blue-700';
        default:
            return 'border-transparent bg-slate-100 text-slate-700';
    }
}

export function statusBadgeClass(status: string): string {
    switch (status) {
        case 'approved':
        case 'resolved':
        case 'completed':
        case 'published':
        case 'active':
        case 'present':
        case 'graded':
        case 'easy':
            return 'border-transparent bg-emerald-100 text-emerald-800';
        case 'submitted':
        case 'under_review':
        case 'in_progress':
        case 'open':
        case 'live':
        case 'scheduled':
        case 'pending':
        case 'late':
        case 'medium':
            return 'border-transparent bg-amber-100 text-amber-800';
        case 'rejected':
        case 'cancelled':
        case 'absent':
        case 'overdue':
        case 'hard':
            return 'border-transparent bg-red-100 text-red-700';
        case 'locked':
        case 'closed':
        case 'archived':
        case 'ended':
            return 'border-transparent bg-indigo-100 text-indigo-800';
        default:
            return 'border-transparent bg-slate-100 text-slate-700';
    }
}
