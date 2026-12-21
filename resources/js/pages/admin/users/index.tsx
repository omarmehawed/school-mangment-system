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
    const { t, localized, enumLabel, formatNumber } = useLocale();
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
        { accessorKey: 'name', header: t('users.name') },
        {
            accessorKey: 'username',
            header: t('users.username'),
            cell: ({ row }) => <LtrText className="font-mono text-xs">{row.original.username}</LtrText>,
        },
        {
            accessorKey: 'email',
            header: t('common.email'),
            cell: ({ row }) => (row.original.email ? <LtrText>{row.original.email}</LtrText> : '—'),
        },
        {
            id: 'roles',
            header: t('users.roles'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex flex-wrap gap-1">
                    {row.original.roles.map((r) => (
                        <Badge key={r.id} variant="secondary">
                            {localized(r, 'display_name') || r.name}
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

    useBreadcrumbs([
        { title: t('navigation.groups.administration'), href: '/admin/users' },
        { title: t('navigation.users'), href: '/admin/users' },
    ]);

    return (
        <>
            <Head title={t('users.title')} />

            <PageHeader
                title={t('users.title')}
                description={t('users.description')}
                actions={
                    <Button asChild>
                        <Link href="/admin/users/create">{t('users.create')}</Link>
                    </Button>
                }
            />

            <div className="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
                <StatCard label={t('users.total')} value={formatNumber(stats.total)} icon={Users} />
                <StatCard label={enumLabel('status', 'active')} value={formatNumber(stats.active)} icon={UserCheck} />
                <StatCard label={enumLabel('status', 'pending_activation')} value={formatNumber(stats.pending_activation)} icon={Clock} />
                <StatCard label={enumLabel('status', 'suspended')} value={formatNumber(stats.suspended)} icon={ShieldAlert} />
                <StatCard label={enumLabel('status', 'disabled')} value={formatNumber(stats.disabled)} icon={UserX} />
                <StatCard label={t('users.recent_7d')} value={formatNumber(stats.recent)} icon={UserPlus} />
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
                            placeholder={t('users.search_placeholder')}
                            className="w-56"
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
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {enumLabel('status', s)}
                                </option>
                            ))}
                        </select>
                        <select
                            value={lastLogin}
                            onChange={(e) => setLastLogin(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{t('users.any_last_login')}</option>
                            <option value="active_30d">{t('users.last_30d')}</option>
                            <option value="never">{t('users.never_logged_in')}</option>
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
        </>
    );
}
