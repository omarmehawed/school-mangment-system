import { Head, Link, router } from '@inertiajs/react';
import { KeyRound, LogOut, Pencil, ShieldCheck, SlidersHorizontal } from 'lucide-react';
import { useMemo, useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { AuditAttribution, type AuditActor } from '@/components/shared/audit-attribution';
import { DirectPermissionsPicker, type PermissionOptionItem } from '@/components/shared/direct-permissions-picker';
import { LtrText } from '@/components/shared/ltr-text';
import { RolePermissionsInfoButton, type RoleWithPermissionsInfo } from '@/components/shared/role-permissions-info-modal';
import { StatusBadge } from '@/components/shared/status-badge';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { User } from '@/types';

type RoleOption = RoleWithPermissionsInfo;
type AuthLogRow = { id: number; event_type: string; result: string; ip_address: string | null; created_at: string };
type SessionRow = { id: string; ip_address: string | null; user_agent: string | null; last_activity: string; is_current: boolean };

type Props = {
    targetUser: User & { phone?: string | null; avatar_url?: string | null };
    audit?: {
        created_by: AuditActor;
        created_at: string | null;
        updated_by: AuditActor;
        updated_at: string | null;
    };
    assignedRoles: string[];
    directPermissions: string[];
    effectivePermissions: string[];
    availableRoles: RoleOption[];
    availablePermissions: PermissionOptionItem[];
    loginHistory: AuthLogRow[];
    activeSessions: SessionRow[];
    statuses: string[];
};

const SELECT_CLASS = 'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs';

export default function UsersShow({
    targetUser,
    audit,
    assignedRoles,
    directPermissions,
    availableRoles,
    availablePermissions,
    loginHistory,
    activeSessions,
    statuses,
}: Props) {
    const { locale, t, localized, enumLabel, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    const [selectedRoles, setSelectedRoles] = useState<string[]>(assignedRoles);
    const [selectedDirect, setSelectedDirect] = useState<string[]>(directPermissions);
    const [savingAccess, setSavingAccess] = useState(false);
    const [statusModalOpen, setStatusModalOpen] = useState(false);
    const [nextStatus, setNextStatus] = useState<string>(String(targetUser.status));
    const [statusBusy, setStatusBusy] = useState(false);

    const inheritedPermissions = useMemo(() => {
        const set = new Set<string>();
        for (const role of availableRoles) {
            if (selectedRoles.includes(role.name)) {
                for (const p of role.permissions ?? []) set.add(p);
            }
        }
        return Array.from(set);
    }, [availableRoles, selectedRoles]);

    const toggleRole = (name: string) => {
        setSelectedRoles((prev) => (prev.includes(name) ? prev.filter((r) => r !== name) : [...prev, name]));
    };

    const saveRolesAndPermissions = () => {
        setSavingAccess(true);
        router.put(
            `/admin/users/${targetUser.id}/roles`,
            { roles: selectedRoles, direct_permissions: selectedDirect },
            { preserveScroll: true, onFinish: () => setSavingAccess(false) },
        );
    };

    const submitStatusChange = () => {
        setStatusBusy(true);
        router.patch(
            `/admin/users/${targetUser.id}/status`,
            { status: nextStatus },
            {
                preserveScroll: true,
                onFinish: () => {
                    setStatusBusy(false);
                    setStatusModalOpen(false);
                },
            },
        );
    };

    const revokeAllSessions = () => {
        if (!window.confirm(t('users.confirm_revoke_sessions'))) return;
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
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={targetUser.name} />

            {/* Executive Hero Card */}
            <Card className="border-primary/20 bg-gradient-to-r from-primary/5 via-white to-white">
                <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-4">
                        <UserAvatar src={targetUser.avatar_url} name={targetUser.name} size="xl" shape="square" eager />
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-xl font-bold">{targetUser.name}</h1>
                                <StatusBadge status={String(targetUser.status)} />
                            </div>
                            <p className="text-xs text-muted-foreground">
                                <LtrText>@{targetUser.username}</LtrText> · {targetUser.email ?? t('users.no_email')}
                            </p>
                            <div className="flex flex-wrap gap-1.5">
                                {assignedRoles.map((r) => (
                                    <Badge key={r} variant="secondary" className="text-[11px]">{r}</Badge>
                                ))}
                                {directPermissions.length > 0 && (
                                    <Badge className="bg-primary text-[11px] text-white">
                                        {isAr ? `+${directPermissions.length} صلاحية إضافية` : `+${directPermissions.length} Direct`}
                                    </Badge>
                                )}
                            </div>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild size="sm" variant="outline">
                            <Link href={`/admin/users/${targetUser.id}/edit`}>
                                <Pencil className="me-1.5 size-3.5" />
                                {t('actions.edit')}
                            </Link>
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => setStatusModalOpen(true)}>
                            <SlidersHorizontal className="me-1.5 size-3.5" />
                            {isAr ? 'تغيير الحالة' : 'Change Status'}
                        </Button>
                        <Button size="sm" variant="outline" onClick={initiateReset}>
                            <KeyRound className="me-1.5 size-3.5" />
                            {t('users.force_password_reset')}
                        </Button>
                        <Button size="sm" variant="destructive" onClick={revokeAllSessions}>
                            <LogOut className="me-1.5 size-3.5" />
                            {t('users.revoke_sessions')}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            {/* Read-Only Account Overview & Audit Attribution */}
            <Card className="bg-white">
                <CardHeader className="pb-2">
                    <CardTitle className="text-base">{isAr ? 'ملخص الحساب والتدقيق' : 'Account Summary & Attribution'}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div className="rounded-lg border bg-slate-50 p-3">
                            <p className="text-muted-foreground">{isAr ? 'اسم المستخدم' : 'Username'}</p>
                            <p className="mt-0.5 font-mono font-semibold" dir="ltr">@{targetUser.username}</p>
                        </div>
                        <div className="rounded-lg border bg-slate-50 p-3">
                            <p className="text-muted-foreground">{isAr ? 'البريد الإلكتروني' : 'Email'}</p>
                            <p className="mt-0.5 font-semibold" dir="ltr">{targetUser.email ?? '—'}</p>
                        </div>
                        <div className="rounded-lg border bg-slate-50 p-3">
                            <p className="text-muted-foreground">{isAr ? 'الجلسات النشطة' : 'Active Sessions'}</p>
                            <p className="mt-0.5 font-semibold" dir="ltr">{activeSessions.length}</p>
                        </div>
                    </div>
                    {audit && (
                        <AuditAttribution
                            variant="full"
                            creator={audit.created_by}
                            createdAt={audit.created_at}
                            updater={audit.updated_by}
                            updatedAt={audit.updated_at}
                        />
                    )}
                </CardContent>
            </Card>

            {/* Roles + External / Direct Extra Permissions */}
            <Card className="bg-white">
                <CardHeader className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <ShieldCheck className="size-4 text-primary" />
                        {isAr ? 'الأدوار والصلاحيات الإضافية المباشرة' : 'Roles & Direct Extra Permissions'}
                    </CardTitle>
                    <Button size="sm" disabled={savingAccess} onClick={saveRolesAndPermissions}>
                        {isAr ? 'حفظ الأدوار والصلاحيات' : 'Save Roles & Permissions'}
                    </Button>
                </CardHeader>
                <CardContent className="space-y-5">
                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 md:grid-cols-3">
                        {availableRoles.map((r) => (
                            <div
                                key={r.id}
                                className="flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-xs hover:bg-slate-50"
                            >
                                <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-2">
                                    <input
                                        type="checkbox"
                                        checked={selectedRoles.includes(r.name)}
                                        onChange={() => toggleRole(r.name)}
                                    />
                                    <span className="truncate font-medium">{localized(r, 'display_name') || r.name}</span>
                                </label>
                                <RolePermissionsInfoButton role={r} availablePermissions={availablePermissions} />
                            </div>
                        ))}
                    </div>

                    <div className="space-y-2 border-t pt-4">
                        <h4 className="text-xs font-semibold text-slate-800">
                            {isAr ? 'صلاحيات إضافية خارج الدور (تُمنح مباشرة لهذا المستخدم)' : 'External / Direct Extra Permissions'}
                        </h4>
                        <DirectPermissionsPicker
                            permissions={availablePermissions}
                            inheritedPermissions={inheritedPermissions}
                            directPermissions={selectedDirect}
                            onChange={setSelectedDirect}
                        />
                    </div>
                </CardContent>
            </Card>

            {/* Recent Login History */}
            {loginHistory.length > 0 && (
                <Card className="bg-white">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-base">{isAr ? 'سجل الدخول الأخير' : 'Recent Authentication Activity'}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-1.5 text-xs">
                        {loginHistory.slice(0, 10).map((log) => (
                            <div key={log.id} className="flex items-center justify-between border-b py-1.5 last:border-0">
                                <span className="font-medium">{log.event_type} · {log.result}</span>
                                <span className="font-mono text-muted-foreground" dir="ltr">
                                    {log.ip_address ?? ''} · {formatDateTime(log.created_at)}
                                </span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            {/* Explicit Change Status Modal */}
            <FormDialog
                open={statusModalOpen}
                onOpenChange={setStatusModalOpen}
                title={isAr ? 'تغيير حالة حساب المستخدم' : 'Change User Account Status'}
                submitLabel={isAr ? 'تحديث الحالة' : 'Update Status'}
                processing={statusBusy}
                onSubmit={submitStatusChange}
            >
                <div className="space-y-2">
                    <Label>{isAr ? 'الحالة الجديدة' : 'New Status'}</Label>
                    <select className={SELECT_CLASS} value={nextStatus} onChange={(e) => setNextStatus(e.target.value)}>
                        {statuses.map((s) => (
                            <option key={s} value={s}>{enumLabel('status', s)}</option>
                        ))}
                    </select>
                </div>
            </FormDialog>
        </div>
    );
}
