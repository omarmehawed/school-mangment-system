export type Option = { id: number; name_en: string; name_ar: string; code?: string };
export type GradeOption = Option & { educational_system_id?: number | null; stage?: Option | null };
export type DocConfig = {
    code: string;
    name_en: string;
    name_ar: string;
    is_required: boolean;
    condition: string;
    separate_front_back: boolean;
    enabled: boolean;
    notes_en?: string;
    notes_ar?: string;
};
export type UploadedDoc = {
    id: number;
    document_code: string;
    label: string;
    side: string;
    original_filename: string;
    file_size: number;
};
export type GuardianForm = {
    full_four_part_name: string;
    relationship_type: string;
    national_id: string;
    nationality: string;
    religion: string;
    marital_status: string;
    educational_qualification: string;
    occupation: string;
    job_title: string;
    employer: string;
    company_name: string;
    company_address: string;
    primary_phone: string;
    secondary_phone: string;
    whatsapp_number: string;
    landline_number: string;
    email: string;
    same_address_as_student: boolean;
    address: string;
    is_primary_communicator: boolean;
    is_financial_responsible: boolean;
    is_deceased: boolean;
};

export type AdmissionApplyProps = {
    school: { name_en: string; name_ar: string; code: string; email?: string | null; primary_phone?: string | null; logo_url?: string | null };
    academicYear: { id: number; code: string; name_en: string; name_ar: string; start_date: string; end_date: string };
    branches: Option[];
    educationalSystems: Option[];
    openGrades: GradeOption[];
    settings: {
        enabled_sections: Record<string, boolean>;
        terms_version: string;
        consent_data_collection_en: string;
        consent_data_collection_ar: string;
        consent_privacy_en: string;
        consent_privacy_ar: string;
        consent_school_rules_en: string;
        consent_school_rules_ar: string;
        consent_photos_en: string;
        consent_photos_ar: string;
        configured_documents: DocConfig[];
        second_language_options: string[];
        heard_about_options: string[];
    };
    resumeApplication?: {
        id: number;
        application_number: string;
        status: string;
        form_payload?: Record<string, unknown>;
        application_documents?: UploadedDoc[];
    } | null;
    prefillParentPayload?: Record<string, unknown> | null;
    parentChildren: Array<{ id: number; student_number: string; full_name: string; grade?: string | null }>;
    isInternal: boolean;
};

export const NATIONALITIES = [
    'Egyptian', 'Saudi', 'Emirati', 'Jordanian', 'Kuwaiti', 'Lebanese',
    'Syrian', 'Sudanese', 'British', 'American', 'French', 'German', 'Other',
];

export const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

export const MARITAL_STATUSES = [
    { value: 'married', en: 'Married', ar: 'متزوج / متزوجة' },
    { value: 'divorced', en: 'Divorced', ar: 'مطلق / مطلقة' },
    { value: 'widowed', en: 'Widowed', ar: 'أرمل / أرملة' },
    { value: 'separated', en: 'Separated', ar: 'منفصل / منفصلة' },
    { value: 'single', en: 'Single', ar: 'أعزب / عزباء' },
];

export const RELATIONSHIP_LABELS: Record<string, { en: string; ar: string }> = {
    father: { en: 'Father', ar: 'الأب' },
    mother: { en: 'Mother', ar: 'الأم' },
    grandfather: { en: 'Grandfather', ar: 'الجد' },
    grandmother: { en: 'Grandmother', ar: 'الجدة' },
    legal_guardian: { en: 'Legal Guardian', ar: 'وصي قانوني' },
    other: { en: 'Other', ar: 'أخرى' },
};

export function emptyGuardian(rel = 'father'): GuardianForm {
    return {
        full_four_part_name: '',
        relationship_type: rel,
        national_id: '',
        nationality: 'Egyptian',
        religion: 'muslim',
        marital_status: 'married',
        educational_qualification: '',
        occupation: '',
        job_title: '',
        employer: '',
        company_name: '',
        company_address: '',
        primary_phone: '',
        secondary_phone: '',
        whatsapp_number: '',
        landline_number: '',
        email: '',
        same_address_as_student: true,
        address: '',
        is_primary_communicator: rel === 'father',
        is_financial_responsible: rel === 'father',
        is_deceased: false,
    };
}

export function calcAgeYearsMonths(dob: string): { years: number; months: number } | null {
    if (!dob) return null;
    const birth = new Date(dob);
    if (Number.isNaN(birth.getTime())) return null;
    const now = new Date();
    let years = now.getFullYear() - birth.getFullYear();
    let months = now.getMonth() - birth.getMonth();
    if (now.getDate() < birth.getDate()) months -= 1;
    if (months < 0) {
        years -= 1;
        months += 12;
    }
    if (years < 0) return null;
    return { years, months };
}

export function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

export type StepKey = 'student' | 'siblings_prev' | 'guardians' | 'contacts' | 'documents' | 'health' | 'review';
