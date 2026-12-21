import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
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
    const { t, localized, enumLabel, formatDateTime, formatNumber } = useLocale();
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
        if (!window.confirm(t('users.confirm_status_change', { status: enumLabel('status', status) }))) {
            return;
        }
        router.patch(`/admin/users/${targetUser.id}/status`, { status });
    };

    const revokeAllSessions = () => {
        if (!window.confirm(t('users.confirm_revoke_sessions'))) {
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

    useBreadcrumbs([
        { title: t('navigation.users'), href: '/admin/users' },
        { title: targetUser.name, href: `/admin/users/${targetUser.id}` },
    ]);

    return (
        <>
            <Head title={targetUser.name} />

            <PageHeader
                title={targetUser.name}
                description={`@${targetUser.username} · ${targetUser.email ?? t('users.no_email')}`}
                badge={<StatusBadge status={targetUser.status} />}
                actions={
                    <>
                        <Button asChild variant="outline">
                            <Link href={`/admin/users/${targetUser.id}/edit`}>{t('actions.edit')}</Link>
                        </Button>
                        <Button variant="outline" onClick={initiateReset}>
                            {t('users.force_password_reset')}
                        </Button>
                        <Button variant="destructive" onClick={revokeAllSessions}>
                            {t('users.revoke_sessions')}
                        </Button>
                    </>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('users.account_lifecycle')}</CardTitle>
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
                            {enumLabel('status', s)}
                        </Button>
                    ))}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('users.assign_roles')}</CardTitle>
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
                                <span>{localized(r, 'display_name') || r.name}</span>
                            </label>
                        ))}
                    </div>
                    <Button onClick={saveRoles}>{t('actions.save')}</Button>
                    <p className="text-xs text-muted-foreground">
                        {t('users.effective_permissions', { count: formatNumber(effectivePermissions.length) })}
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('users.active_sessions')}</CardTitle>
                </CardHeader>
                <CardContent>
                    {activeSessions.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('users.no_active_sessions')}</p>
                    ) : (
                        <div className="space-y-2">
                            {activeSessions.map((s) => (
                                <div key={s.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                    <div>
                                        <div className="font-medium">
                                            <LtrText>{s.ip_address ?? t('users.unknown_ip')}</LtrText>{' '}
                                            {s.is_current && <Badge>{t('common.current')}</Badge>}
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
                                        {t('users.revoke')}
                                    </Button>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('users.login_history')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b">
                                <tr>
                                    <th className="p-2 text-start">{t('users.event')}</th>
                                    <th className="p-2 text-start">{t('users.result')}</th>
                                    <th className="p-2 text-start">{t('users.ip')}</th>
                                    <th className="p-2 text-start">{t('users.timestamp')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {loginHistory.map((log) => (
                                    <tr key={log.id} className="border-b last:border-0">
                                        <td className="p-2 font-mono text-xs">{log.event_type}</td>
                                        <td className="p-2">
                                            <Badge variant="outline">{log.result}</Badge>
                                        </td>
                                        <td className="p-2 text-xs">
                                            <LtrText>{log.ip_address ?? '—'}</LtrText>
                                        </td>
                                        <td className="p-2 text-xs text-muted-foreground">{formatDateTime(log.created_at)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </>
    );
}
