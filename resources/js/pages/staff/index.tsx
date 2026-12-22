import { Head, Link, router } from '@inertiajs/react';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';
import { Calendar, Clock, FileWarning, GraduationCap, ShieldAlert, UserCheck, Users } from 'lucide-react';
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
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';

type StaffRow = {
    id: number;
    employee_number: string;
    first_name: string | null;
    last_name: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
    job_title_en: string;
    job_title_ar: string;
    staff_type: string;
    status: string;
    phone: string | null;
    branch?: { id: number; name_en: string; name_ar: string; code: string } | null;
    department?: { id: number; name_en: string; name_ar: string } | null;
    user?: { id: number; username: string; status: string } | null;
};

type Props = {
    staff: { data: StaffRow[]; links: PaginationLink[]; total: number };
    stats: {
        total: number;
        active: number;
        teachers: number;
        on_leave_today: number;
        expiring_contracts: number;
        expiring_documents: number;
        pending_leave_requests: number;
    };
    branches: { id: number; name_en: string; name_ar: string }[];
    departments: { id: number; name_en: string; name_ar: string }[];
    staffTypes: string[];
    statuses: string[];
    filters: {
        search: string;
        branch_id: string;
        department_id: string;
        staff_type: string;
        status: string;
        has_account: string;
        expiring_days: number;
    };
};

export default function StaffIndex({ staff, stats, branches, departments, staffTypes, statuses, filters }: Props) {
    const { locale, t, localized, enumLabel, formatNumber } = useLocale();
    const [search, setSearch] = useState(filters.search);
    const [branchId, setBranchId] = useState(String(filters.branch_id ?? ''));
    const [departmentId, setDepartmentId] = useState(String(filters.department_id ?? ''));
    const [staffType, setStaffType] = useState(String(filters.staff_type ?? ''));
    const [status, setStatus] = useState(String(filters.status ?? ''));

    useInstantSearch('/staff', {
        search,
        branch_id: branchId,
        department_id: departmentId,
        staff_type: staffType,
        status,
    });

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/staff',
            { search, branch_id: branchId, department_id: departmentId, staff_type: staffType, status },
            { preserveState: true, replace: true },
        );
    };

    const resetFilters = () => {
        setSearch('');
        setBranchId('');
        setDepartmentId('');
        setStaffType('');
        setStatus('');
        router.get('/staff', {}, { preserveState: true, replace: true });
    };

    const fullName = (row: StaffRow): string => {
        const single = `${row.first_name ?? ''} ${row.last_name ?? ''}`.trim();
        if (single) {
            return single;
        }
        const ar = `${row.first_name_ar ?? ''} ${row.last_name_ar ?? ''}`.trim();
        const en = `${row.first_name_en ?? ''} ${row.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const columns: LegacyColumnDef<StaffRow, unknown>[] = [
        {
            accessorKey: 'employee_number',
            header: t('staff.fields.employee_number'),
            cell: ({ row }) => <LtrText className="font-mono text-xs">{row.original.employee_number}</LtrText>,
        },
        {
            id: 'name',
            header: t('users.name'),
            cell: ({ row }) => (
                <div>
                    <div className="font-medium">{fullName(row.original)}</div>
                    <div className="text-xs text-muted-foreground">{localized(row.original, 'job_title')}</div>
                </div>
            ),
        },
        {
            accessorKey: 'staff_type',
            header: t('staff.fields.staff_type'),
            cell: ({ row }) => <Badge variant="secondary">{enumLabel('staff_type', row.original.staff_type)}</Badge>,
        },
        {
            id: 'branch',
            header: t('academic.offerings.branch'),
            cell: ({ row }) => localized(row.original.branch),
        },
        {
            id: 'department',
            header: t('navigation.departments'),
            cell: ({ row }) => localized(row.original.department) || '—',
        },
        {
            id: 'account',
            header: t('staff.tabs.account'),
            cell: ({ row }) =>
                row.original.user ? (
                    <LtrText className="font-mono text-xs">@{row.original.user.username}</LtrText>
                ) : (
                    <span className="text-xs text-muted-foreground">—</span>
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
                        <Link href={`/staff/${row.original.id}`}>{t('actions.view')}</Link>
                    </Button>
                    <Button asChild size="sm" variant="ghost">
                        <Link href={`/staff/${row.original.id}/edit`}>{t('actions.edit')}</Link>
                    </Button>
                </div>
            ),
        },
    ];

    useBreadcrumbs([
        { title: t('staff.section'), href: '/staff' },
        { title: t('staff.directory.title'), href: '/staff' },
    ]);

    return (
        <>
            <Head title={t('staff.directory.title')} />

            <PageHeader
                title={t('staff.directory.title')}
                description={t('staff.directory.description')}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant={staffType === 'teacher' ? 'default' : 'outline'}
                            size="sm"
                            onClick={() => {
                                const next = staffType === 'teacher' ? '' : 'teacher';
                                setStaffType(next);
                                router.get('/staff', { staff_type: next }, { preserveState: true, replace: true });
                            }}
                        >
                            {t('staff.directory.teachers_only')}
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/staff/classifications">
                                {locale === 'ar' ? 'المسميات الوظيفية والتصنيفات' : 'Job Titles & Classifications'}
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link href="/staff/create">{t('staff.directory.add')}</Link>
                        </Button>
                    </div>
                }
            />

            <div className="grid grid-cols-2 gap-4 md:grid-cols-4 lg:grid-cols-7">
                <StatCard label={t('staff.stats.total')} value={formatNumber(stats.total)} icon={Users} />
                <StatCard label={t('staff.stats.active')} value={formatNumber(stats.active)} icon={UserCheck} />
                <StatCard label={t('staff.stats.teachers')} value={formatNumber(stats.teachers)} icon={GraduationCap} />
                <StatCard label={t('staff.stats.on_leave')} value={formatNumber(stats.on_leave_today)} icon={Clock} />
                <StatCard label={t('staff.stats.expiring_contracts')} value={formatNumber(stats.expiring_contracts)} icon={ShieldAlert} />
                <StatCard label={t('staff.stats.expiring_documents')} value={formatNumber(stats.expiring_documents)} icon={FileWarning} />
                <StatCard label={t('staff.stats.pending_leaves')} value={formatNumber(stats.pending_leave_requests)} icon={Calendar} />
            </div>

            <DataTable
                data={staff.data}
                columns={columns}
                paginationLinks={staff.links}
                toolbar={
                    <form onSubmit={applyFilters} className="flex flex-wrap items-center gap-2">
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={t('staff.directory.search_placeholder')}
                            className="w-60"
                        />
                        <select
                            value={branchId}
                            onChange={(e) => setBranchId(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{t('staff.directory.all_branches')}</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)}
                                </option>
                            ))}
                        </select>
                        <select
                            value={departmentId}
                            onChange={(e) => setDepartmentId(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{t('staff.directory.all_departments')}</option>
                            {departments.map((d) => (
                                <option key={d.id} value={d.id}>
                                    {localized(d)}
                                </option>
                            ))}
                        </select>
                        <select
                            value={staffType}
                            onChange={(e) => setStaffType(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{t('staff.directory.all_types')}</option>
                            {staffTypes.map((st) => (
                                <option key={st} value={st}>
                                    {enumLabel('staff_type', st)}
                                </option>
                            ))}
                        </select>
                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{t('staff.directory.all_statuses')}</option>
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {enumLabel('staff_status', s)}
                                </option>
                            ))}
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
