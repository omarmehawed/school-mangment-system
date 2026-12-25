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
    specialization: string | null;
};

export type WorkspaceSummary = {
    today_sessions_count: number;
    assigned_subjects_count: number;
    assigned_classes_count: number;
    assigned_students_count: number;
    homework_awaiting_grading_count: number;
    upcoming_exams_count: number;
    pending_grade_entries_count: number;
    open_requests_count: number;
    open_referrals_count: number;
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
            return 'border-transparent bg-destructive/15 text-destructive';
        case 'high':
            return 'border-transparent bg-warning/20 text-warning-foreground dark:text-warning';
        case 'medium':
            return 'border-transparent bg-info/15 text-info';
        default:
            return 'border-transparent bg-muted text-muted-foreground';
    }
}

export function statusBadgeClass(status: string): string {
    switch (status) {
        case 'approved':
        case 'resolved':
        case 'completed':
        case 'published':
        case 'present':
        case 'graded':
            return 'border-transparent bg-success/15 text-success';
        case 'submitted':
        case 'under_review':
        case 'in_progress':
        case 'late':
            return 'border-transparent bg-warning/20 text-warning-foreground dark:text-warning';
        case 'rejected':
        case 'cancelled':
        case 'absent':
            return 'border-transparent bg-destructive/15 text-destructive';
        default:
            return 'border-transparent bg-muted text-muted-foreground';
    }
}
