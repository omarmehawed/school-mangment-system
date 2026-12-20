import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { useLocale } from '@/lib/i18n';
import type { User } from '@/types';

type RoleOption = { id: number; name: string; display_name_en: string | null; display_name_ar: string | null };
type PermissionOption = { id: number; name: string; module: string; display_name_en: string | null; display_name_ar: string | null };
type AuthLogRow = { id: number; event_type: string; result: string; ip_address: string | null; created_at: string };
type SessionRow = { id: string; ip_address: string | null; user_agent: string | null; last_activity: string; is_current: boolean };

type Props = {
    targetUser: User;
    assignedRoles: string[];
    directPermissions: string[];
    effectivePermissions: string[];
    availableRoles: RoleOption[];
    availablePermissions: PermissionOption[];
    loginHistory: AuthLogRow[];
    activeSessions: SessionRow[];
    statuses: string[];
};

export default function UsersShow({
    targetUser,
    assignedRoles,
    directPermissions,
    effectivePermissions,
    availableRoles,
    loginHistory,
    activeSessions,
    statuses,
}: Props) {
    const { locale, t } = useLocale();
    const [selectedRoles, setSelectedRoles] = useState<string[]>(assignedRoles);

    const toggleRole = (name: string) => {
        setSelectedRoles((prev) => (prev.includes(name) ? prev.filter((r) => r !== name) : [...prev, name]));
    };

    const saveRoles = () => {
        router.put(`/admin/users/${targetUser.id}/roles`, {
            roles: selectedRoles,
            direct_permissions: directPermissions,
        });
    };

    const changeStatus = (status: string) => {
        if (!window.confirm(`Change account status to "${status}"?`)) {
            return;
        }
        router.patch(`/admin/users/${targetUser.id}/status`, { status });
    };

    const revokeAllSessions = () => {
        if (!window.confirm('Revoke all active sessions for this user?')) {
            return;
        }
        router.post(`/admin/users/${targetUser.id}/revoke-sessions`);
    };

    const initiateReset = () => {
        router.post(`/admin/users/${targetUser.id}/reset-password`, {
            force_change: true,
            revoke_sessions: true,
            send_reset_link: Boolean(targetUser.email),
        });
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: t('users'), href: '/admin/users' },
                { title: targetUser.name, href: `/admin/users/${targetUser.id}` },
            ]}
        >
            <Head title={targetUser.name} />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">{targetUser.name}</h1>
                        <p className="text-sm text-muted-foreground">
                            @{targetUser.username} · {targetUser.email ?? 'No email'} ·{' '}
                            <Badge variant={targetUser.status === 'active' ? 'default' : 'outline'}>{targetUser.status}</Badge>
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline">
                            <Link href={`/admin/users/${targetUser.id}/edit`}>{t('edit')}</Link>
                        </Button>
                        <Button variant="outline" onClick={initiateReset}>
                            {locale === 'ar' ? 'إعادة تعيين كلمة المرور' : 'Force Password Reset'}
                        </Button>
                        <Button variant="destructive" onClick={revokeAllSessions}>
                            {locale === 'ar' ? 'إنهاء الجلسات' : 'Revoke All Sessions'}
                        </Button>
                    </div>
                </div>

                {/* Account Lifecycle Controls */}
                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'حالة الحساب' : 'Account Lifecycle'}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        {statuses.map((s) => (
                            <Button
                                key={s}
                                size="sm"
                                variant={targetUser.status === s ? 'default' : 'outline'}
                                disabled={targetUser.status === s}
                                onClick={() => changeStatus(s)}
                            >
                                {s}
                            </Button>
                        ))}
                    </CardContent>
                </Card>

                {/* Assign Roles */}
                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'الأدوار المعينة' : 'Assigned Roles'}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 md:grid-cols-3">
                            {availableRoles.map((r) => (
                                <label key={r.id} className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={selectedRoles.includes(r.name)}
                                        onChange={() => toggleRole(r.name)}
                                    />
                                    <span>{locale === 'ar' ? (r.display_name_ar ?? r.name) : (r.display_name_en ?? r.name)}</span>
                                </label>
                            ))}
                        </div>
                        <Button onClick={saveRoles}>{t('save')}</Button>
                        <p className="text-xs text-muted-foreground">
                            {locale === 'ar' ? 'إجمالي الصلاحيات الفعّالة:' : 'Effective Permissions:'} {effectivePermissions.length}
                        </p>
                    </CardContent>
                </Card>

                {/* Active Sessions */}
                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'الجلسات النشطة' : 'Active Sessions'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {activeSessions.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {locale === 'ar' ? 'لا توجد جلسات نشطة مسجلة.' : 'No active database sessions recorded.'}
                            </p>
                        ) : (
                            <div className="space-y-2">
                                {activeSessions.map((s) => (
                                    <div key={s.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                        <div>
                                            <div className="font-medium">
                                                {s.ip_address ?? 'Unknown IP'} {s.is_current && <Badge>Current</Badge>}
                                            </div>
                                            <div className="text-xs text-muted-foreground">{s.user_agent}</div>
                                        </div>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                router.post(`/admin/users/${targetUser.id}/revoke-sessions`, { session_id: s.id })
                                            }
                                        >
                                            {locale === 'ar' ? 'إنهاء' : 'Revoke'}
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Login History */}
                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'سجل الدخول والأمان' : 'Login & Security History'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="border-b">
                                    <tr>
                                        <th className="p-2 text-start">Event</th>
                                        <th className="p-2 text-start">Result</th>
                                        <th className="p-2 text-start">IP</th>
                                        <th className="p-2 text-start">Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {loginHistory.map((log) => (
                                        <tr key={log.id} className="border-b last:border-0">
                                            <td className="p-2 font-mono text-xs">{log.event_type}</td>
                                            <td className="p-2">
                                                <Badge variant="outline">{log.result}</Badge>
                                            </td>
                                            <td className="p-2 text-xs">{log.ip_address ?? '—'}</td>
                                            <td className="p-2 text-xs text-muted-foreground">
                                                {new Date(log.created_at).toLocaleString()}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
