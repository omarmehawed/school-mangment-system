export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
    links?: Array<{ url: string | null; label: string; active: boolean }>;
};

export type BilingualItem = {
    id: number;
    name_en: string;
    name_ar: string;
    code?: string;
};

export type ExamRow = {
    id: number;
    code: string;
    title: string;
    exam_type_id: number;
    exam_type_en: string;
    exam_type_ar: string;
    exam_period_id: number | null;
    exam_period_en: string;
    exam_period_ar: string;
    branch_id: number;
    branch_en: string;
    branch_ar: string;
    academic_year_id: number;
    academic_term_id: number | null;
    subject_id: number;
    subject_en: string;
    subject_ar: string;
    grade_level_id: number;
    grade_en: string;
    grade_ar: string;
    target_class_ids: number[];
    target_classes_label: string;
    max_score: number;
    pass_mark: number;
    duration_minutes: number;
    window_start_at: string | null;
    window_end_at: string | null;
    delivery_mode: string;
    attempts_allowed: number;
    scoring_rule: string;
    status: string;
    grading_status: string;
    published_at: string | null;
    participations_count: number;
    seat_allocations_count: number;
    graded_scores_count: number;
    has_approved_paper: boolean;
};

export type ExamTypeRow = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    allows_online: boolean;
    allows_paper: boolean;
    needs_committees: boolean;
    needs_invigilators: boolean;
    retake_allowed: boolean;
    auto_grading_allowed: boolean;
    grading_component_id: number | null;
    separate_pass_mark: boolean;
    is_active: boolean;
    grading_component?: BilingualItem | null;
};

export type ExamPeriodRow = {
    id: number;
    branch_id: number;
    academic_year_id: number;
    academic_term_id: number | null;
    name_en: string;
    name_ar: string;
    start_date: string;
    end_date: string;
    timetable_behavior: string;
    status: string;
    branch?: BilingualItem | null;
    academic_year?: BilingualItem | null;
    academic_term?: BilingualItem | null;
    grade_levels?: BilingualItem[];
};

export type QuestionOptionRow = {
    id?: number;
    text: string;
    is_correct: boolean;
    display_order?: number;
};

export type QuestionTagRow = {
    id: number;
    name: string;
    slug: string;
};

export type QuestionRow = {
    id: number;
    subject_id: number;
    learning_unit_id: number | null;
    lesson_id: number | null;
    type: string;
    difficulty: string;
    text: string;
    default_points: number;
    exact_match_answer: string | null;
    explanation: string | null;
    extensible_meta: Record<string, unknown> | null;
    status: string;
    subject?: BilingualItem | null;
    learning_unit?: { id: number; title: string } | null;
    lesson?: { id: number; title: string } | null;
    options?: QuestionOptionRow[];
    tags?: QuestionTagRow[];
};

export type StaffLookup = {
    id: number;
    branch_id: number;
    employee_number: string | null;
    first_name: string | null;
    last_name: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
};

export type CommitteeRoomRow = {
    id: number;
    exam_committee_id: number;
    classroom_id: number;
    exam_capacity: number;
    classroom?: { id: number; name: string; code: string | null; capacity: number } | null;
};

export type CommitteeInvigilatorRow = {
    id: number;
    exam_id: number;
    exam_committee_id: number;
    staff_profile_id: number;
    role: string;
    replaced_by_staff_id: number | null;
    replacement_reason: string | null;
    staff_profile?: StaffLookup | null;
    replaced_by_staff?: StaffLookup | null;
};

export type CommitteeRow = {
    id: number;
    branch_id: number;
    exam_period_id: number | null;
    code: string;
    name_en: string;
    name_ar: string;
    type: string;
    status: string;
    seat_allocations_count?: number;
    branch?: BilingualItem | null;
    exam_period?: BilingualItem | null;
    rooms?: CommitteeRoomRow[];
    invigilator_assignments?: CommitteeInvigilatorRow[];
};

export type IncidentRow = {
    id: number;
    exam_id: number;
    exam_committee_id: number | null;
    student_id: number | null;
    incident_type: string;
    description: string;
    evidence_path: string | null;
    status: string;
    resolution_note: string | null;
    escalated_behavior_incident_id: number | null;
    created_at: string | null;
    exam?: { id: number; code: string; title: string } | null;
    committee?: BilingualItem | null;
    student?: {
        id: number;
        student_number: string | null;
        first_name_en: string | null;
        last_name_en: string | null;
        first_name_ar: string | null;
        last_name_ar: string | null;
    } | null;
    reporter?: { id: number; name: string } | null;
    escalated_behavior_incident?: { id: number; incident_number: string } | null;
};

export type ExamLookups = {
    branches: BilingualItem[];
    academic_years: BilingualItem[];
    academic_terms: Array<BilingualItem & { academic_year_id: number }>;
    grade_levels: BilingualItem[];
    school_classes: Array<BilingualItem & { branch_id: number; grade_level_id: number }>;
    subjects: BilingualItem[];
    grading_components: BilingualItem[];
    exam_types_all: Array<BilingualItem & { retake_allowed: boolean }>;
    exam_periods_all: Array<BilingualItem & { branch_id: number; status: string }>;
    classrooms: Array<{ id: number; branch_id: number; name: string; code: string | null; capacity: number }>;
    question_tags: QuestionTagRow[];
    learning_units: Array<{ id: number; title: string }>;
    lessons: Array<{ id: number; learning_unit_id: number; title: string }>;
    staff_profiles: StaffLookup[];
    report_types: string[];
};

export type ExamPermissions = {
    can_create: boolean;
    can_manage: boolean;
    can_view_bank: boolean;
    can_manage_bank: boolean;
    can_manage_papers: boolean;
    can_approve_papers: boolean;
    can_manage_committees: boolean;
    can_invigilate: boolean;
    can_grade: boolean;
    can_moderate: boolean;
    can_publish: boolean;
    can_manage_incidents: boolean;
    can_view_reports: boolean;
    can_export_reports: boolean;
};

export type ExamFilters = {
    tab: string;
    search: string;
    branch_id: string | number | null;
    academic_year_id: string | number | null;
    academic_term_id: string | number | null;
    exam_period_id: string | number | null;
    grade_level_id: string | number | null;
    school_class_id: string | number | null;
    subject_id: string | number | null;
    exam_id: string | number | null;
    status: string | null;
    difficulty: string | null;
    question_type: string | null;
    tag_id: string | number | null;
    report_type: string;
};

export function staffDisplayName(staff: StaffLookup | null | undefined, isAr: boolean): string {
    if (!staff) {
        return '—';
    }
    const ar = `${staff.first_name_ar ?? ''} ${staff.last_name_ar ?? ''}`.trim();
    const en = `${staff.first_name_en ?? ''} ${staff.last_name_en ?? ''}`.trim();
    const plain = `${staff.first_name ?? ''} ${staff.last_name ?? ''}`.trim();
    const name = isAr ? ar || en || plain : en || ar || plain;
    return name || staff.employee_number || `#${staff.id}`;
}

export function statusBadgeClass(status: string): string {
    switch (status) {
        case 'published':
        case 'approved':
        case 'active':
        case 'completed':
        case 'resolved':
        case 'present':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'scheduled':
        case 'ready':
        case 'in_progress':
        case 'graded':
            return 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300';
        case 'moderation':
        case 'moderated':
        case 'under_review':
        case 'open':
        case 'absent_excused':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
        case 'cancelled':
        case 'absent':
        case 'withdrawn':
            return 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300';
        default:
            return 'bg-muted text-muted-foreground';
    }
}
