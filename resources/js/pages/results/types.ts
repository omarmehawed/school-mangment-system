export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type BilingualNamed = {
    id: number;
    name_en: string;
    name_ar: string;
};

export type StudentSummary = {
    id: number;
    student_number: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
};

export type ResultsFilters = {
    tab?: string;
    search: string;
    academic_year_id: number | null;
    academic_term_id: number | null;
    school_class_id: number | null;
    subject_id: number | null;
    status: string;
};

export type ResultsKpis = {
    calculated_results: number;
    published_results: number;
    dirty_results: number;
    issued_documents: number;
    open_appeals: number;
};

export type ReadinessRow = {
    school_class_id: number;
    class_name_en: string;
    class_name_ar: string;
    subject_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    total_students: number;
    approved_scores_count: number;
    calculated_count: number;
    published_count: number;
    dirty_count: number;
    is_ready: boolean;
};

export type AssessmentScoreRow = {
    id: number;
    student_id: number;
    subject_id: number;
    grading_component_id: number;
    source_type: string;
    source_ref: string;
    score: number | null;
    max_score: number;
    status: string;
    student?: StudentSummary | null;
    subject?: BilingualNamed | null;
    grading_component?: BilingualNamed | null;
    academic_term?: BilingualNamed | null;
};

export type SubjectResultRow = {
    id: number;
    student_id: number;
    subject_id: number;
    school_class_id: number;
    final_score: number;
    max_score: number;
    percentage: number;
    grade_label: string | null;
    passed: boolean;
    status: string;
    is_dirty: boolean;
    student?: StudentSummary | null;
    subject?: BilingualNamed | null;
    school_class?: BilingualNamed | null;
    academic_term?: BilingualNamed | null;
};

export type TermResultRow = {
    id: number;
    student_id: number;
    total_score: number;
    max_score: number;
    percentage: number;
    grade_label: string | null;
    class_rank: number | null;
    passed: boolean;
    status: string;
    is_dirty: boolean;
    student?: StudentSummary | null;
    school_class?: BilingualNamed | null;
    academic_term?: BilingualNamed | null;
};

export type AnnualResultRow = {
    id: number;
    student_id: number;
    total_score: number;
    max_score: number;
    percentage: number;
    grade_label: string | null;
    academic_decision: string | null;
    passed: boolean;
    status: string;
    is_dirty: boolean;
    student?: StudentSummary | null;
    school_class?: BilingualNamed | null;
};

export type ReportCardTemplateRow = {
    id: number;
    name_en: string;
    name_ar: string;
    document_type: string;
    educational_stage_id: number | null;
    layout_config: {
        blocks?: string[];
        language?: string;
        show_rank?: boolean;
        show_attendance?: boolean;
        show_comments?: boolean;
        [key: string]: unknown;
    } | null;
    educational_stage?: BilingualNamed | null;
};

export type IssuedDocumentRow = {
    id: number;
    document_number: string;
    document_type: string;
    status: string;
    issued_at: string;
    student?: StudentSummary | null;
    template?: BilingualNamed | null;
    academic_year?: BilingualNamed | null;
    academic_term?: BilingualNamed | null;
};

export type BatchPdfJobRow = {
    id: number;
    status: string;
    total_items: number;
    processed_items: number;
    created_at: string;
};

export type GradeAppealRow = {
    id: number;
    student_id: number;
    subject_result_id: number;
    reason: string;
    status: string;
    decision_note: string | null;
    student?: StudentSummary | null;
    subject_result?: {
        id: number;
        subject?: BilingualNamed | null;
    } | null;
};

export type ResultsLookups = {
    academicYears: Array<BilingualNamed & { is_current?: boolean }>;
    academicTerms: Array<BilingualNamed & { academic_year_id: number }>;
    classes: Array<BilingualNamed & { grade_level_id: number }>;
    subjects: BilingualNamed[];
    gradingPolicies: Array<BilingualNamed & { version: number; is_locked: boolean }>;
    gradingComponents: Array<BilingualNamed & { grading_policy_id: number; weight: number }>;
};

export function studentDisplayName(student: StudentSummary | null | undefined, isAr: boolean): string {
    if (!student) {
        return '-';
    }
    const ar = `${student.first_name_ar ?? ''} ${student.last_name_ar ?? ''}`.trim();
    const en = `${student.first_name_en ?? ''} ${student.last_name_en ?? ''}`.trim();
    const name = isAr ? ar || en : en || ar;
    return name || student.student_number || `#${student.id}`;
}
