import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { messages, type LocaleCode } from '@/i18n/messages';

export type { LocaleCode };

const legacyTranslations: Record<LocaleCode, Record<string, string>> = {
    en: {
        loginTitle: 'Log in',
        loginHeading: 'Log in to your account',
        loginIdentifier: 'Username or Email',
        loginIdentifierPlaceholder: 'username or email@school.edu',
        password: 'Password',
        currentPassword: 'Current Password',
        newPassword: 'New Password',
        confirmPassword: 'Confirm Password',
        rememberMe: 'Remember me',
        forgotPassword: 'Forgot your password?',
        loginButton: 'Log in',
        noAccount: "Don't have an account?",
        signUp: 'Sign up',
        changePasswordTitle: 'Change Password',
        changePasswordDesc: 'You must update your password before continuing.',
        updatePassword: 'Update Password',
        accountDisabledTitle: 'Account Disabled',
        accountDisabledDesc: 'Your account has been suspended or disabled. Please contact school administration.',
        accountPendingTitle: 'Account Pending Activation',
        accountPendingDesc: 'Your account is awaiting activation by school administration.',
        accessDeniedTitle: 'Access Denied',
        accessDeniedDesc: 'You do not have permission to access this resource.',
        backToLogin: 'Back to Login',
        backToDashboard: 'Back to Dashboard',
        users: 'Users',
        roles: 'Roles & Permissions',
        createUser: 'Create User',
        editUser: 'Edit User',
        createRole: 'Create Role',
        editRole: 'Edit Role',
        search: 'Search',
        filter: 'Filter',
        reset: 'Reset',
        save: 'Save Changes',
        cancel: 'Cancel',
        status: 'Status',
        actions: 'Actions',
        view: 'View',
        edit: 'Edit',
        delete: 'Delete',
        duplicate: 'Duplicate',
    },
    ar: {
        loginTitle: 'تسجيل الدخول',
        loginHeading: 'تسجيل الدخول إلى حسابك',
        loginIdentifier: 'اسم المستخدم أو البريد الإلكتروني',
        loginIdentifierPlaceholder: 'اسم المستخدم أو email@school.edu',
        password: 'كلمة المرور',
        currentPassword: 'كلمة المرور الحالية',
        newPassword: 'كلمة المرور الجديدة',
        confirmPassword: 'تأكيد كلمة المرور',
        rememberMe: 'تذكرني',
        forgotPassword: 'نسيت كلمة المرور؟',
        loginButton: 'تسجيل الدخول',
        noAccount: 'ليس لديك حساب؟',
        signUp: 'إنشاء حساب',
        changePasswordTitle: 'تغيير كلمة المرور',
        changePasswordDesc: 'يجب تحديث كلمة المرور قبل المتابعة.',
        updatePassword: 'تحديث كلمة المرور',
        accountDisabledTitle: 'الحساب معطّل',
        accountDisabledDesc: 'تم إيقاف أو تعطيل حسابك. يرجى التواصل مع إدارة المدرسة.',
        accountPendingTitle: 'الحساب بانتظار التفعيل',
        accountPendingDesc: 'حسابك بانتظار التفعيل من قِبل إدارة المدرسة.',
        accessDeniedTitle: 'غير مصرح بالدخول',
        accessDeniedDesc: 'ليست لديك الصلاحية للوصول إلى هذه الصفحة.',
        backToLogin: 'العودة لتسجيل الدخول',
        backToDashboard: 'العودة للوحة التحكم',
        users: 'المستخدمون',
        roles: 'الأدوار والصلاحيات',
        createUser: 'إنشاء مستخدم',
        editUser: 'تعديل مستخدم',
        createRole: 'إنشاء دور',
        editRole: 'تعديل دور',
        search: 'بحث',
        filter: 'تصفية',
        reset: 'إعادة تعيين',
        save: 'حفظ التغييرات',
        cancel: 'إلغاء',
        status: 'الحالة',
        actions: 'الإجراءات',
        view: 'عرض',
        edit: 'تعديل',
        delete: 'حذف',
        duplicate: 'نسخ',
    },
};

export function useLocale() {
    const page = usePage<{
        locale?: LocaleCode;
        direction?: 'ltr' | 'rtl';
        school?: {
            branding?: {
                primary_color?: string;
                secondary_color?: string;
                accent_color?: string;
            } | null;
        } | null;
    }>();
    const locale: LocaleCode = page.props.locale === 'ar' ? 'ar' : 'en';
    const direction: 'ltr' | 'rtl' = locale === 'ar' ? 'rtl' : 'ltr';
    const branding = page.props.school?.branding;

    useEffect(() => {
        document.documentElement.lang = locale;
        document.documentElement.dir = direction;
        if (branding?.primary_color) {
            document.documentElement.style.setProperty('--brand-primary', branding.primary_color);
        }
        if (branding?.secondary_color) {
            document.documentElement.style.setProperty('--brand-secondary', branding.secondary_color);
        }
        if (branding?.accent_color) {
            document.documentElement.style.setProperty('--brand-accent', branding.accent_color);
        }
    }, [locale, direction, branding?.primary_color, branding?.secondary_color, branding?.accent_color]);

    const t = (key: string): string =>
        messages[locale][key] ??
        legacyTranslations[locale][key] ??
        messages.en[key] ??
        legacyTranslations.en[key] ??
        key;

    const formatNumber = (value: number): string => new Intl.NumberFormat(locale === 'ar' ? 'ar-EG' : 'en-US').format(value);

    const formatDate = (value: string | Date): string =>
        new Intl.DateTimeFormat(locale === 'ar' ? 'ar-EG' : 'en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
        }).format(typeof value === 'string' ? new Date(value) : value);

    return { locale, direction, isRtl: direction === 'rtl', t, formatNumber, formatDate };
}
