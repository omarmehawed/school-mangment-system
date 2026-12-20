import { Head, Link, router } from '@inertiajs/react';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';
import { Clock, ShieldAlert, UserCheck, UserPlus, Users, UserX } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { DataTable, type PaginationLink } from '@/components/tables/data-table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AdministrationLayout from '@/layouts/administration/layout';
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
    filters: {
        search: string;
        role: string;
        status: string;
        created_from: string;
        created_to: string;
        last_login: string;
    };
};

export default function UsersIndex({ users, stats, roles, statuses, filters }: Props) {
    const { locale, t } = useLocale();
    const [search, setSearch] = useState(filters.search);
    const [role, setRole] = useState(filters.role);
    const [status, setStatus] = useState(filters.status);
    const [lastLogin, setLastLogin] = useState(filters.last_login);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/users', { search, role, status, last_login: lastLogin }, { preserveState: true, replace: true });
    };

    const resetFilters = () => {
        setSearch('');
        setRole('');
        setStatus('');
        setLastLogin('');
        router.get('/admin/users', {}, { preserveState: true, replace: true });
    };

    const columns: LegacyColumnDef<UserRow, unknown>[] = [
        { accessorKey: 'id', header: '#' },
        { accessorKey: 'name', header: locale === 'ar' ? 'الاسم' : 'Name' },
        {
            accessorKey: 'username',
            header: locale === 'ar' ? 'اسم المستخدم' : 'Username',
            cell: ({ row }) => <LtrText className="font-mono text-xs">{row.original.username}</LtrText>,
        },
        {
            accessorKey: 'email',
            header: locale === 'ar' ? 'البريد الإلكتروني' : 'Email',
            cell: ({ row }) => (row.original.email ? <LtrText>{row.original.email}</LtrText> : '—'),
        },
        {
            id: 'roles',
            header: locale === 'ar' ? 'الأدوار' : 'Roles',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex flex-wrap gap-1">
                    {row.original.roles.map((r) => (
                        <Badge key={r.id} variant="secondary">
                            {locale === 'ar' ? (r.display_name_ar ?? r.name) : (r.display_name_en ?? r.name)}
                        </Badge>
                    ))}
                </div>
            ),
        },
        {
            accessorKey: 'status',
            header: t('common.status'),
            cell: ({ row }) => <StatusBadge status={row.original.status} />,
        },
        {
            id: 'actions',
            header: t('common.actions'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex gap-2">
                    <Button asChild size="sm" variant="outline">
                        <Link href={`/admin/users/${row.original.id}`}>{t('actions.view')}</Link>
                    </Button>
                    <Button asChild size="sm" variant="ghost">
                        <Link href={`/admin/users/${row.original.id}/edit`}>{t('actions.edit')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <AdministrationLayout breadcrumbs={[{ title: t('navigation.users'), href: '/admin/users' }]}>
            <Head title={t('navigation.users')} />

            <PageHeader
                title={t('navigation.users')}
                description={locale === 'ar' ? 'إدارة حسابات المستخدمين والحالات والأدوار' : 'Manage user accounts, statuses, and assigned roles'}
                actions={
                    <Button asChild>
                        <Link href="/admin/users/create">{t('createUser')}</Link>
                    </Button>
                }
            />

            <div className="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
                <StatCard label={locale === 'ar' ? 'الإجمالي' : 'Total'} value={stats.total} icon={Users} />
                <StatCard label={locale === 'ar' ? 'نشط' : 'Active'} value={stats.active} icon={UserCheck} />
                <StatCard label={locale === 'ar' ? 'بانتظار التفعيل' : 'Pending'} value={stats.pending_activation} icon={Clock} />
                <StatCard label={locale === 'ar' ? 'موقوف' : 'Suspended'} value={stats.suspended} icon={ShieldAlert} />
                <StatCard label={locale === 'ar' ? 'معطّل' : 'Disabled'} value={stats.disabled} icon={UserX} />
                <StatCard label={locale === 'ar' ? 'حديث (7 أيام)' : 'Recent (7d)'} value={stats.recent} icon={UserPlus} />
            </div>

            <DataTable
                data={users.data}
                columns={columns}
                paginationLinks={users.links}
                toolbar={
                    <form onSubmit={applyFilters} className="flex flex-wrap items-center gap-2">
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={locale === 'ar' ? 'الاسم، اسم المستخدم، أو البريد...' : 'Name, username, or email...'}
                            className="w-56"
                        />
                        <select
                            value={role}
                            onChange={(e) => setRole(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{locale === 'ar' ? 'كل الأدوار' : 'All Roles'}</option>
                            {roles.map((r) => (
                                <option key={r.id} value={r.name}>
                                    {locale === 'ar' ? (r.display_name_ar ?? r.name) : (r.display_name_en ?? r.name)}
                                </option>
                            ))}
                        </select>
                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{locale === 'ar' ? 'كل الحالات' : 'All Statuses'}</option>
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {t(`status.${s}`)}
                                </option>
                            ))}
                        </select>
                        <select
                            value={lastLogin}
                            onChange={(e) => setLastLogin(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{locale === 'ar' ? 'آخر تسجيل دخول' : 'Any Last Login'}</option>
                            <option value="active_30d">{locale === 'ar' ? 'آخر 30 يوماً' : 'Last 30 days'}</option>
                            <option value="never">{locale === 'ar' ? 'لم يسجل دخولاً' : 'Never logged in'}</option>
                        </select>
                        <Button type="submit" size="sm">
                            {t('actions.filter')}
                        </Button>
                        <Button type="button" size="sm" variant="outline" onClick={resetFilters}>
                            {t('actions.reset')}
                        </Button>
                    </form>
                }
            />
        </AdministrationLayout>
    );
}
