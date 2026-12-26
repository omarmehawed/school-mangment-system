export type GuardianProfile = {
    id: number;
    full_name_en: string;
    full_name_ar: string;
    email: string | null;
    primary_phone: string | null;
    secondary_phone: string | null;
    photo_url: string | null;
    occupation: string | null;
    workplace: string | null;
    address: string | null;
    city: string | null;
    country: string | null;
    preferred_locale: string | null;
};

export type ChildSwitcherItem = {
    id: number;
    student_number: string | null;
    full_name_en: string;
    full_name_ar: string;
    is_platform_suspended?: boolean;
    platform_suspension_type?: string | null;
    platform_suspended_reason?: string | null;
    platform_suspended_until?: string | null;
    unblock_requested_at?: string | null;
    photo_url: string | null;
    relationship_type: string | null;
    grade_level_en: string | null;
    grade_level_ar: string | null;
    class_name_en: string | null;
    class_name_ar: string | null;
    branch_id: number | null;
    branch_name_en: string | null;
    branch_name_ar: string | null;
    academic_year_en: string | null;
    academic_year_ar: string | null;
    can_view_academic: boolean;
    can_view_financial: boolean;
    can_receive_notifications: boolean;
    is_primary_contact: boolean;
    finance_enabled: boolean;
};

export type ParentPortalBaseProps = {
    guardian: GuardianProfile;
    children: ChildSwitcherItem[];
    selected_child_id: number | null;
    selectedChild: ChildSwitcherItem | null;
    financeEnabled: boolean;
    canViewFinancial: boolean;
    unreadNotificationsCount: number;
};

export type AttendanceSummary = {
    present: number;
    absent: number;
    late: number;
    excused: number;
    total: number;
    rate: number;
};

export type ChildFinancialSummary = {
    has_account: boolean;
    account_number: string | null;
    currency_code: string;
    total_charged: number;
    total_discounted: number;
    total_paid: number;
    outstanding_balance: number;
    overdue_balance: number;
    next_due_date: string | null;
    next_due_amount: number | null;
    status: string;
};

export type ParentHomeworkItem = {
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

export type PortalNotificationItem = {
    id: string;
    type: string;
    data: Record<string, unknown>;
    read_at: string | null;
    created_at: string | null;
};

export type FinanceAccessState = 'available' | 'module_disabled' | 'restricted' | 'no_child';

export function pickLocale(
    isAr: boolean,
    en: string | null | undefined,
    ar: string | null | undefined,
): string {
    if (isAr) {
        return ar || en || '';
    }
    return en || ar || '';
}

export function getInitials(name: string): string {
    const parts = name
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (parts.length === 0) {
        return '?';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return `${parts[0][0] ?? ''}${parts[parts.length - 1][0] ?? ''}`.toUpperCase();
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

export function formatCurrency(amount: number, currencyCode: string, locale: string): string {
    const intlLocale = INTL_LOCALES[locale] ?? 'en-US';
    try {
        return new Intl.NumberFormat(intlLocale, {
            style: 'currency',
            currency: currencyCode || 'USD',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(amount);
    } catch {
        return `${amount.toFixed(2)} ${currencyCode}`;
    }
}

export function withChildQuery(basePath: string, childId: number | null | undefined): string {
    if (!childId) {
        return basePath;
    }
    const separator = basePath.includes('?') ? '&' : '?';
    return `${basePath}${separator}child_id=${childId}`;
}
