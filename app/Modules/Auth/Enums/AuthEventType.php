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
}
