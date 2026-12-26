import type { CalendarRecord } from '@/components/attendance/attendance-calendar-grid';
import type { AuditActor } from '@/components/shared/audit-attribution';

export type ProfileTabId = 'overview' | 'academic' | 'finance' | 'affairs' | 'guardians_documents';

export type StudentProfilePermissions = {
    overview_view: boolean;
    profile_edit: boolean;
    academic_view: boolean;
    finance_view: boolean;
    affairs_view: boolean;
    documents_view: boolean;
    documents_create: boolean;
    documents_edit: boolean;
    documents_delete: boolean;
    guardians_view: boolean;
    guardians_create: boolean;
    guardians_edit: boolean;
    guardians_delete: boolean;
    manage_platform_access?: boolean;
};

export type StudentFinanceData = {
    currency_code: string;
    account: {
        account_number: string;
        total_charged: string;
        total_discounted: string;
        total_paid: string;
        balance: string;
    } | null;
    invoices: Array<{
        id: number;
        invoice_number: string;
        total_amount: string;
        paid_amount: string;
        outstanding_amount: string;
        currency_code: string;
        status: string;
        issue_date: string | null;
        due_date: string | null;
    }>;
    installment_plans: Array<{
        id: number;
        plan_number: string;
        name_en: string;
        name_ar: string;
        total_planned_amount: string;
        installment_count: number;
        status: string;
        installments: Array<{
            id: number;
            sequence_number: number;
            due_date: string;
            amount_due: string;
            paid_amount: string;
            remaining_amount: string;
            status: string;
        }>;
    }>;
    discounts: Array<{
        id: number;
        discount_name_en_snapshot: string;
        discount_name_ar_snapshot: string;
        calculated_amount: string;
        status: string;
        reason: string | null;
    }>;
    payments: Array<{
        id: number;
        reference: string;
        amount: string;
        currency_code: string;
        status: string;
        confirmed_at: string | null;
        created_at: string | null;
        payment_method?: { name_en: string; name_ar: string } | null;
    }>;
};

export type StudentProfileProps = {
    student: {
        id: number;
        student_number: string | null;
        first_name_ar: string | null;
        middle_name_ar?: string | null;
        last_name_ar: string | null;
        first_name_en: string | null;
        middle_name_en?: string | null;
        last_name_en: string | null;
        display_name_en?: string;
        display_name_ar?: string;
        avatar_url?: string | null;
        date_of_birth: string | null;
        age_years?: number | null;
        is_legal_id_age?: boolean;
        gender: string | null;
        nationality: string | null;
        primary_phone: string | null;
        personal_email: string | null;
        address?: string | null;
        city?: string | null;
        country?: string | null;
        identification_number_masked: string | null;
        status: string;
        is_platform_suspended?: boolean;
        platform_suspended_reason?: string | null;
        audit_attribution?: {
            created_by: AuditActor;
            created_at: string | null;
            updated_by: AuditActor;
            updated_at: string | null;
            suspended_by?: AuditActor;
            suspended_at?: string | null;
        };
        guardian_links: Array<{
            id: number;
            relationship_type: string;
            is_primary_contact: boolean;
            has_legal_custody: boolean;
            effective_to: string | null;
            created_at?: string | null;
            updated_at?: string | null;
            creator?: AuditActor;
            updater?: AuditActor;
            guardian?: {
                id?: number;
                first_name_en: string | null;
                last_name_en: string | null;
                first_name_ar: string | null;
                last_name_ar: string | null;
                primary_phone: string;
                email?: string | null;
            } | null;
        }>;
        emergency_contacts: Array<{
            id: number;
            contact_name: string;
            relationship: string;
            primary_phone: string;
            priority_order: number;
            status: string;
        }>;
        previous_schools: Array<{
            id: number;
            school_name: string;
            last_grade_name: string | null;
            leaving_date: string | null;
        }>;
        admission_applications: Array<{
            id: number;
            application_number: string;
            status: string;
            application_date: string;
            admission_period?: { name_en: string; name_ar: string } | null;
            requested_grade_level?: { name_en: string; name_ar: string } | null;
        }>;
        documents: Array<{
            id: number;
            title: string;
            original_filename: string;
            verification_status: string;
            uploaded_at?: string | null;
            updated_at?: string | null;
            verified_at?: string | null;
            uploader?: AuditActor;
            verifier?: AuditActor;
            updater?: AuditActor;
            document_type?: { name_en: string; name_ar: string; code?: string | null } | null;
        }>;
        enrollments: Array<{
            id: number;
            enrollment_number: string;
            enrollment_status: string;
            academic_year?: { name_en: string; name_ar: string } | null;
            branch?: { name_en: string; name_ar: string } | null;
            grade_level?: { name_en: string; name_ar: string } | null;
            school_class?: { name_en: string; name_ar: string; code?: string | null } | null;
        }>;
        status_histories: Array<{
            id: number;
            old_status: string | null;
            new_status: string;
            reason: string;
            changed_at: string;
            actor?: AuditActor;
        }>;
    };
    can: StudentProfilePermissions;
    kpis: {
        attendance_rate: number | null;
        fee_balance: string | null;
        fee_currency: string | null;
        latest_exam_average: number | null;
    };
    allowedTransitions: string[];
    attendanceData?: {
        month: string;
        attendance_rate?: number | null;
        records: CalendarRecord[];
        left_early_dates: string[];
        authorized_pickups: Array<{ id: number; full_name: string; relationship: string; phone: string; is_verified: boolean }>;
        can_manage_pickups: boolean;
    } | null;
    affairsIncidents?: Array<{
        id: number;
        incident_number: string;
        severity: string;
        status: string;
        description: string;
        incident_date: string | null;
        actor?: AuditActor;
        updated_at?: string | null;
    }> | null;
    learningData?: {
        subjects: Array<{
            space_id: number;
            subject_name_en: string;
            subject_name_ar: string;
            progress: {
                published_lessons: number;
                viewed_lessons: number;
                completed_lessons: number;
                homework_assigned: number;
                homework_submitted: number;
                homework_graded: number;
            };
        }>;
    } | null;
    examResultsData?: Array<{
        id: number;
        subject_name_en: string;
        subject_name_ar: string;
        obtained_score: string;
        max_score: string;
        percentage: number | null;
        grade_band: string | null;
        actor?: AuditActor;
        updated_at?: string | null;
    }> | null;
    financeData?: StudentFinanceData | null;
    guardians: Array<{
        id: number;
        first_name_en: string | null;
        last_name_en: string | null;
        first_name_ar: string | null;
        last_name_ar: string | null;
        primary_phone: string;
    }>;
    documentTypes: Array<{ id: number; name_en: string; name_ar: string; code?: string | null }>;
};
