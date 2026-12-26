export type StudentProfile = {
    id: number;
    student_number: string | null;
    full_name_en: string;
    full_name_ar: string;
    date_of_birth: string | null;
    gender: string | null;
    preferred_locale: string | null;
    academic_year_en: string | null;
    academic_year_ar: string | null;
    stage_name_en: string | null;
    stage_name_ar: string | null;
    grade_level_en: string | null;
    grade_level_ar: string | null;
    class_name_en: string | null;
    class_name_ar: string | null;
    photo_url?: string | null;
};

export type StudentHomeworkItem = {
    id: number;
    subject_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    title: string;
    instructions: string | null;
    due_at: string | null;
    max_score: number | null;
    allow_late: boolean;
    homework_status: string;
    deadline_status: 'open' | 'due_soon' | 'overdue' | 'closed' | string;
    submission_status: 'not_submitted' | 'draft' | 'submitted' | 'graded' | 'returned' | string;
    bucket: 'todo' | 'submitted' | 'closed' | string;
    submitted_at: string | null;
    earned_score: number | null;
    feedback: string | null;
};

export function pickLocale(isAr: boolean, en: string | null | undefined, ar: string | null | undefined): string {
    if (isAr) {
        return ar || en || '';
    }
    return en || ar || '';
}

const INTL_LOCALES: Record<string, string> = {
    ar: 'ar-SA',
    en: 'en-US',
};

export function formatShortDate(iso: string | null | undefined, locale: string): string {
    if (!iso) {
        return '—';
    }
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) {
        return iso;
    }
    return new Intl.DateTimeFormat(INTL_LOCALES[locale] ?? 'en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    }).format(d);
}

export function formatDateTime(iso: string | null | undefined, locale: string): string {
    if (!iso) {
        return '—';
    }
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) {
        return iso;
    }
    return new Intl.DateTimeFormat(INTL_LOCALES[locale] ?? 'en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(d);
}
