import { Head, Link, router, usePage } from '@inertiajs/react';
import { CheckSquare, Clock, ShieldAlert, ShieldCheck, Trash2, UserCheck, UserPlus, Users, UserX } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { LtrText } from '@/components/shared/ltr-text';
import { MobileRecordCard } from '@/components/shared/mobile-record-card';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { UserAvatar } from '@/components/shared/user-avatar';
import { type PaginationLink } from '@/components/tables/data-table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type RoleSummary = {
    id: number;
    name: string;
    display_name_en: string | null;
    display_name_ar: string | null;
};

type UserRow = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    status: string;
    last_login_at: string | null;
    created_at: string;
    roles: RoleSummary[];
};

type Props = {
    users: { data: UserRow[]; links: PaginationLink[]; total: number };
    stats: {
        total: number;
        active: number;
        pending_activation: number;
        suspended: number;
        disabled: number;
        recent: number;
    };
    roles: RoleSummary[];
    statuses: string[];
    trashedCount?: number;
    can?: { view_trash?: boolean; delete?: boolean };
    filters: {
        search: string;
        role: string;
        status: string;
        created_from: string;
        created_to: string;
        last_login: string;
    };
};

export default function UsersIndex({ users, stats, roles, statuses, trashedCount = 0, can, filters }: Props) {
    const { locale, t, localized, enumLabel, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const pageProps = usePage().props as { auth?: { user?: { id?: number } } };
    const currentUserId = pageProps.auth?.user?.id;

    const [search, setSearch] = useState(filters.search ?? '');
    const [role, setRole] = useState(filters.role ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [createdFrom, setCreatedFrom] = useState(filters.created_from ?? '');
    const [createdTo, setCreatedTo] = useState(filters.created_to ?? '');
    const [lastLogin, setLastLogin] = useState(filters.last_login ?? '');
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [deletingUser, setDeletingUser] = useState<UserRow | null>(null);
    const [deletingBusy, setDeletingBusy] = useState(false);

    const confirmDeleteUser = () => {
        if (!deletingUser) return;
        setDeletingBusy(true);
        router.delete(`/users/${deletingUser.id}`, {
            preserveScroll: true,
            onFinish: () => {
                setDeletingBusy(false);
                setDeletingUser(null);
            },
        });
    };

    useBreadcrumbs([{ title: t('users.title'), href: '/admin/users' }]);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/users',
            {
                search,
                role,
                status,
                created_from: createdFrom,
                created_to: createdTo,
                last_login: lastLogin,
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setSearch('');
        setRole('');
        setStatus('');
        setCreatedFrom('');
        setCreatedTo('');
        setLastLogin('');
        setSelectedIds([]);
        router.get('/admin/users', {}, { preserveState: true, replace: true });
    };

    const allPageIds = users.data.map((u) => u.id);
    const allSelected = allPageIds.length > 0 && allPageIds.every((id) => selectedIds.includes(id));

    const toggleAll = (checked: boolean) => setSelectedIds(checked ? allPageIds : []);
    const toggleOne = (id: number, checked: boolean) =>
        setSelectedIds((prev) => (checked ? Array.from(new Set([...prev, id])) : prev.filter((x) => x !== id)));

    const runBulkAction = (action: 'activate' | 'suspend' | 'archive' | 'revoke_sessions') => {
        if (selectedIds.length === 0) return;
        router.post(
            '/admin/users/bulk-action',
            { user_ids: selectedIds, action },
            {
                preserveScroll: true,
                onSuccess: () => setSelectedIds([]),
            },
        );
    };

    return (
        <>
            <Head title={t('users.title')} />

            <PageHeader
                title={t('users.title')}
                description={t('users.description')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {can?.view_trash && (
                            <Button variant="outline" asChild data-test="users-trash-btn">
                                <Link href="/admin/users/trash">
                                    <Trash2 className="me-1.5 h-4 w-4 text-rose-600" />
                                    {isAr ? 'سلة محذوفات المستخدمين' : 'Deleted Users Trash'}
                                    {trashedCount > 0 && (
                                        <Badge variant="destructive" className="ms-1.5 px-1.5 py-0 text-[10px]">{trashedCount}</Badge>
                                    )}
                                </Link>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link href="/admin/roles/access-review">
                                <ShieldCheck className="me-1.5 h-4 w-4" />
                                {isAr ? 'مراجعة الصلاحيات' : 'Access Review'}
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href="/admin/users/create">
                                <UserPlus className="me-1.5 h-4 w-4" />
                                {t('users.create')}
                            </Link>
                        </Button>
                    </div>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard label={t('users.stats.total')} value={formatNumber(stats.total)} icon={Users} />
                <StatCard label={t('users.stats.active')} value={formatNumber(stats.active)} icon={UserCheck} />
                <StatCard label={t('users.stats.pending')} value={formatNumber(stats.pending_activation)} icon={Clock} />
                <StatCard label={t('users.stats.suspended')} value={formatNumber(stats.suspended)} icon={ShieldAlert} />
                <StatCard label={t('users.stats.disabled')} value={formatNumber(stats.disabled)} icon={UserX} />
            </div>

            {/* Filters Form including Created From / To */}
            <form onSubmit={applyFilters} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2 lg:grid-cols-6">
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder={t('users.search_placeholder')}
                    className="lg:col-span-2"
                />
                <select
                    value={role}
                    onChange={(e) => setRole(e.target.value)}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{t('users.all_roles')}</option>
                    {roles.map((r) => (
                        <option key={r.id} value={r.name}>
                            {localized(r, 'display_name') || r.name}
                        </option>
                    ))}
                </select>
                <select
                    value={status}
                    onChange={(e) => setStatus(e.target.value)}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{t('users.all_statuses')}</option>
                    {statuses.map((st) => (
                        <option key={st} value={st}>
                            {enumLabel('account_status', st)}
                        </option>
                    ))}
                </select>
                <select
                    value={lastLogin}
                    onChange={(e) => setLastLogin(e.target.value)}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{isAr ? 'آخر دخول (الكل)' : 'Last Login (All)'}</option>
                    <option value="active_30d">{isAr ? 'نشط آخر 30 يوماً' : 'Active in last 30 days'}</option>
                    <option value="never">{isAr ? 'لم يسجل دخول أبداً' : 'Never logged in'}</option>
                </select>
                <div className="flex items-center gap-2">
                    <Button type="submit" size="sm" className="flex-1">
                        {t('actions.filter')}
                    </Button>
                    <Button type="button" size="sm" variant="outline" onClick={resetFilters}>
                        {t('actions.reset')}
                    </Button>
                </div>
                <div className="flex items-center gap-2 sm:col-span-2 lg:col-span-3">
                    <span className="shrink-0 text-xs text-muted-foreground">{isAr ? 'تاريخ الإنشاء من:' : 'Created from:'}</span>
                    <Input type="date" value={createdFrom} onChange={(e) => setCreatedFrom(e.target.value)} className="h-9" />
                    <span className="shrink-0 text-xs text-muted-foreground">{isAr ? 'إلى:' : 'To:'}</span>
                    <Input type="date" value={createdTo} onChange={(e) => setCreatedTo(e.target.value)} className="h-9" />
                </div>
            </form>

            {/* Bulk Actions Bar */}
            {selectedIds.length > 0 && (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-primary/30 bg-primary/5 px-4 py-2.5">
                    <div className="flex items-center gap-2 text-sm font-medium">
                        <CheckSquare className="h-4 w-4 text-primary" />
                        <span>
                            {isAr
                                ? `تم تحديد ${formatNumber(selectedIds.length)} حساب`
                                : `${formatNumber(selectedIds.length)} account(s) selected`}
                        </span>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button size="sm" variant="outline" onClick={() => runBulkAction('activate')}>
                            {isAr ? 'تفعيل' : 'Activate'}
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => runBulkAction('suspend')}>
                            {isAr ? 'إيقاف مؤقت' : 'Suspend'}
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => runBulkAction('revoke_sessions')}>
                            {isAr ? 'إنهاء الجلسات' : 'Revoke Sessions'}
                        </Button>
                        <Button size="sm" variant="destructive" onClick={() => runBulkAction('archive')}>
                            {isAr ? 'أرشفة' : 'Archive'}
                        </Button>
                        <Button size="sm" variant="ghost" onClick={() => setSelectedIds([])}>
                            {isAr ? 'إلغاء' : 'Clear'}
                        </Button>
                    </div>
                </div>
            )}

            {/* Mobile Card View (< md) */}
            <div className="space-y-3 md:hidden">
                {users.data.length === 0 ? (
                    <Card className="bg-white">
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            {isAr ? 'لا توجد حسابات مطابقة.' : 'No accounts match the selected filters.'}
                        </CardContent>
                    </Card>
                ) : (
                    users.data.map((u) => {
                        const isSelf = currentUserId === u.id;
                        return (
                            <MobileRecordCard
                                key={u.id}
                                selected={selectedIds.includes(u.id)}
                                checkbox={
                                    <Checkbox
                                        checked={selectedIds.includes(u.id)}
                                        onCheckedChange={(c) => toggleOne(u.id, Boolean(c))}
                                    />
                                }
                                avatar={<UserAvatar name={u.name} size="sm" />}
                                title={u.name}
                                subtitle={<LtrText>{u.email || u.username}</LtrText>}
                                status={<StatusBadge status={u.status} />}
                                fields={[
                                    {
                                        label: t('users.username'),
                                        value: <span className="font-mono"><LtrText>{u.username}</LtrText></span>,
                                    },
                                    {
                                        label: t('users.roles'),
                                        value:
                                            u.roles.length > 0 ? (
                                                <div className="flex flex-wrap gap-1">
                                                    {u.roles.map((r) => (
                                                        <Badge key={r.id} variant="secondary" className="text-[10px]">
                                                            {localized(r, 'display_name') || r.name}
                                                        </Badge>
                                                    ))}
                                                </div>
                                            ) : (
                                                '—'
                                            ),
                                    },
                                ]}
                                actions={
                                    <>
                                        <Button variant="outline" size="sm" asChild>
                                            <Link href={`/admin/users/${u.id}`}>{t('actions.view')}</Link>
                                        </Button>
                                        <Button variant="outline" size="sm" asChild>
                                            <Link href={`/admin/users/${u.id}/edit`}>{t('actions.edit')}</Link>
                                        </Button>
                                        {can?.delete && !isSelf && (
                                            <Button
                                                variant="destructive"
                                                size="sm"
                                                onClick={() => setDeletingUser(u)}
                                            >
                                                <Trash2 className="me-1 size-3.5" />
                                                {t('actions.delete')}
                                            </Button>
                                        )}
                                    </>
                                }
                            />
                        );
                    })
                )}
            </div>

            {/* Desktop Users Table (>= md) */}
            <Card className="hidden bg-white md:block">
                <CardHeader>
                    <CardTitle className="text-base">
                        {isAr ? `الحسابات (${formatNumber(users.total)})` : `Accounts (${formatNumber(users.total)})`}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/40 text-start text-xs uppercase text-muted-foreground">
                                    <th className="w-10 px-4 py-2.5">
                                        <Checkbox checked={allSelected} onCheckedChange={(c) => toggleAll(Boolean(c))} />
                                    </th>
                                    <th className="px-4 py-2.5 text-start">{t('users.name')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('users.username')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('common.email')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('users.roles')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('common.status')}</th>
                                    <th className="px-4 py-2.5 text-end">{t('common.actions')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="py-10 text-center text-muted-foreground">
                                            {isAr ? 'لا توجد حسابات مطابقة.' : 'No accounts match the selected filters.'}
                                        </td>
                                    </tr>
                                ) : (
                                    users.data.map((u) => {
                                        const isSelf = currentUserId === u.id;
                                        return (
                                            <tr key={u.id} className="border-b last:border-0 hover:bg-muted/20">
                                                <td className="px-4 py-2.5">
                                                    <Checkbox
                                                        checked={selectedIds.includes(u.id)}
                                                        onCheckedChange={(c) => toggleOne(u.id, Boolean(c))}
                                                    />
                                                </td>
                                                <td className="px-4 py-2.5 font-medium">{u.name}</td>
                                                <td className="px-4 py-2.5 font-mono text-xs">
                                                    <LtrText>{u.username}</LtrText>
                                                </td>
                                                <td className="px-4 py-2.5 text-xs">
                                                    {u.email ? <LtrText>{u.email}</LtrText> : '—'}
                                                </td>
                                                <td className="px-4 py-2.5">
                                                    <div className="flex flex-wrap gap-1">
                                                        {u.roles.map((r) => (
                                                            <Badge key={r.id} variant="secondary">
                                                                {localized(r, 'display_name') || r.name}
                                                            </Badge>
                                                        ))}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-2.5">
                                                    <StatusBadge status={u.status} />
                                                </td>
                                                <td className="px-4 py-2.5 text-end">
                                                    <div className="flex justify-end gap-1.5">
                                                        <Button variant="outline" size="sm" asChild>
                                                            <Link href={`/admin/users/${u.id}`}>{t('actions.view')}</Link>
                                                        </Button>
                                                        <Button variant="ghost" size="sm" asChild>
                                                            <Link href={`/admin/users/${u.id}/edit`}>{t('actions.edit')}</Link>
                                                        </Button>
                                                        {can?.delete && !isSelf && (
                                                            <Button
                                                                variant="ghost"
                                                                size="sm"
                                                                className="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                                                onClick={() => setDeletingUser(u)}
                                                            >
                                                                <Trash2 className="me-1 size-3.5" />
                                                                {t('actions.delete')}
                                                            </Button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <ConfirmDialog
                open={deletingUser !== null}
                onOpenChange={(open) => !open && setDeletingUser(null)}
                title={isAr ? 'نقل المستخدم إلى سلة المحذوفات' : 'Move User to Trash'}
                description={
                    isAr
                        ? `سيتم نقل حساب «${deletingUser?.name ?? ''}» إلى سلة المحذوفات وإنهاء جميع جلساته النشطة. يمكنك استعادته لاحقاً من سلة المحذوفات.`
                        : `Move "${deletingUser?.name ?? ''}" to Trash and revoke all active sessions? You can restore this account later from Deleted Users Trash.`
                }
                confirmLabel={isAr ? 'نقل للسلة' : 'Move to Trash'}
                destructive
                loading={deletingBusy}
                onConfirm={confirmDeleteUser}
            />
        </>
    );
}
