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

export type Auth = {
    user: User;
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
