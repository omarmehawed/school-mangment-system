<?php

declare(strict_types=1);

namespace App\Modules\Auth\Enums;

enum AuthEventType: string
{
    case LoginSucceeded = 'login_succeeded';
    case LoginFailed = 'login_failed';
    case LoginBlockedStatus = 'login_blocked_status';
    case Logout = 'logout';
    case PasswordResetRequested = 'password_reset_requested';
    case PasswordResetCompleted = 'password_reset_completed';
    case PasswordChanged = 'password_changed';
    case AccountCreated = 'account_created';
    case AccountActivated = 'account_activated';
    case AccountSuspended = 'account_suspended';
    case AccountDisabled = 'account_disabled';
    case AccountArchived = 'account_archived';
    case SessionRevoked = 'session_revoked';
    case RolesUpdated = 'roles_updated';
    case PermissionsUpdated = 'permissions_updated';
    case AdminCreated = 'admin_created';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::LoginSucceeded => $locale === 'ar' ? 'تسجيل دخول ناجح' : 'Login Succeeded',
            self::LoginFailed => $locale === 'ar' ? 'فشل تسجيل الدخول' : 'Login Failed',
            self::LoginBlockedStatus => $locale === 'ar' ? 'دخول محظور بسبب حالة الحساب' : 'Login Blocked by Status',
            self::Logout => $locale === 'ar' ? 'تسجيل الخروج' : 'Logout',
            self::PasswordResetRequested => $locale === 'ar' ? 'طلب إعادة تعيين كلمة المرور' : 'Password Reset Requested',
            self::PasswordResetCompleted => $locale === 'ar' ? 'اكتملت إعادة تعيين كلمة المرور' : 'Password Reset Completed',
            self::PasswordChanged => $locale === 'ar' ? 'تم تغيير كلمة المرور' : 'Password Changed',
            self::AccountCreated => $locale === 'ar' ? 'إنشاء حساب' : 'Account Created',
            self::AccountActivated => $locale === 'ar' ? 'تفعيل حساب' : 'Account Activated',
            self::AccountSuspended => $locale === 'ar' ? 'إيقاف حساب مؤقتاً' : 'Account Suspended',
            self::AccountDisabled => $locale === 'ar' ? 'تعطيل حساب' : 'Account Disabled',
            self::AccountArchived => $locale === 'ar' ? 'أرشفة حساب' : 'Account Archived',
            self::SessionRevoked => $locale === 'ar' ? 'إنهاء الجلسات' : 'Session Revoked',
            self::RolesUpdated => $locale === 'ar' ? 'تحديث الأدوار' : 'Roles Updated',
            self::PermissionsUpdated => $locale === 'ar' ? 'تحديث الصلاحيات' : 'Permissions Updated',
            self::AdminCreated => $locale === 'ar' ? 'إنشاء مدير النظام بالمدرسة' : 'Administrator Created',
        };
    }
}
