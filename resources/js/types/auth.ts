export type User = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    phone?: string | null;
    status: string;
    preferred_locale: 'en' | 'ar';
    last_login_at?: string | null;
    must_change_password?: boolean;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type AccountSummary = {
    full_name: string;
    email: string | null;
    username: string;
    phone: string | null;
    status: string;
    avatar_url: string | null;
    account_number: string | null;
    role_type: 'student' | 'parent' | 'teacher' | 'administrator' | 'staff';
    role_label: string;
    role_names: string[];
    grade_name: string | null;
    class_name: string | null;
    student_class_label: string | null;
    job_title: string | null;
    department_name: string | null;
    linked_children_count: number | null;
    last_login_at: string | null;
    created_at: string | null;
    profile_url: string;
};

export type ActiveSession = {
    id: string;
    device: string;
    browser: string;
    platform: string;
    ip_address: string | null;
    last_activity_at: string | null;
    login_at: string | null;
    is_current: boolean;
};

export type Auth = {
    user: User;
    account?: AccountSummary | null;
    roles?: string[];
    permissions?: string[];
    is_school_administrator?: boolean;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
