import { Head, Link, router } from '@inertiajs/react';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { DataTable } from '@/components/tables/data-table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AdministrationLayout from '@/layouts/administration/layout';
import { useLocale } from '@/lib/i18n';

type RoleRow = {
    id: number;
    name: string;
    display_name_en: string | null;
    display_name_ar: string | null;
    scope: string;
    is_system: boolean;
    is_protected: boolean;
    is_active: boolean;
    users_count: number;
    permissions_count: number;
};

type Props = {
    roles: RoleRow[];
    filters: { search: string };
};

export default function RolesIndex({ roles, filters }: Props) {
    const { locale, t } = useLocale();
    const [search, setSearch] = useState(filters.search);
    const [roleToDelete, setRoleToDelete] = useState<RoleRow | null>(null);

    const submitSearch = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/roles', { search }, { preserveState: true, replace: true });
    };

    const confirmDelete = () => {
        if (!roleToDelete) return;
        router.delete(`/admin/roles/${roleToDelete.id}`, {
            onFinish: () => setRoleToDelete(null),
        });
    };

    const columns: LegacyColumnDef<RoleRow, unknown>[] = [
        {
            accessorKey: 'name',
            header: locale === 'ar' ? 'الدور' : 'Role',
            cell: ({ row }) => (
                <div>
                    <div className="font-medium">
                        {locale === 'ar'
                            ? (row.original.display_name_ar ?? row.original.name)
                            : (row.original.display_name_en ?? row.original.name)}
                    </div>
                    <LtrText className="font-mono text-xs text-muted-foreground">{row.original.name}</LtrText>
                </div>
            ),
        },
        {
            accessorKey: 'scope',
            header: locale === 'ar' ? 'النطاق' : 'Scope',
            cell: ({ row }) => <Badge variant="outline">{row.original.scope}</Badge>,
        },
        {
            id: 'type',
            header: locale === 'ar' ? 'النوع' : 'Type',
            cell: ({ row }) =>
                row.original.is_protected ? (
                    <Badge>Protected</Badge>
                ) : row.original.is_system ? (
                    <Badge variant="secondary">System</Badge>
                ) : (
                    <Badge variant="outline">Custom</Badge>
                ),
        },
        { accessorKey: 'users_count', header: locale === 'ar' ? 'المستخدمون' : 'Users' },
        { accessorKey: 'permissions_count', header: locale === 'ar' ? 'الصلاحيات' : 'Permissions' },
        {
            accessorKey: 'is_active',
            header: t('common.status'),
            cell: ({ row }) => <StatusBadge status={row.original.is_active ? 'active' : 'inactive'} />,
        },
        {
            id: 'actions',
            header: t('common.actions'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex flex-wrap gap-2">
                    <Button asChild size="sm" variant="outline">
                        <Link href={`/admin/roles/${row.original.id}`}>{t('actions.view')}</Link>
                    </Button>
                    <Button asChild size="sm" variant="ghost">
                        <Link href={`/admin/roles/${row.original.id}/edit`}>{t('actions.edit')}</Link>
                    </Button>
                    <Button size="sm" variant="ghost" onClick={() => router.post(`/admin/roles/${row.original.id}/duplicate`)}>
                        {t('actions.duplicate')}
                    </Button>
                    {!row.original.is_system && !row.original.is_protected && row.original.users_count === 0 && (
                        <Button size="sm" variant="destructive" onClick={() => setRoleToDelete(row.original)}>
                            {t('actions.delete')}
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AdministrationLayout breadcrumbs={[{ title: t('navigation.roles'), href: '/admin/roles' }]}>
            <Head title={t('navigation.roles')} />

            <PageHeader
                title={t('navigation.roles')}
                description={locale === 'ar' ? 'إدارة أدوار المدرسة ومصفوفة الصلاحيات' : 'Manage school roles and permission matrices'}
                actions={
                    <Button asChild>
                        <Link href="/admin/roles/create">{t('createRole')}</Link>
                    </Button>
                }
            />

            <DataTable
                data={roles}
                columns={columns}
                toolbar={
                    <form onSubmit={submitSearch} className="flex gap-2">
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={locale === 'ar' ? 'ابحث عن دور...' : 'Search roles...'}
                            className="w-64"
                        />
                        <Button type="submit" size="sm">
                            {t('common.search')}
                        </Button>
                    </form>
                }
            />

            <ConfirmDialog
                open={roleToDelete !== null}
                onOpenChange={(open) => !open && setRoleToDelete(null)}
                title={locale === 'ar' ? 'حذف الدور المخصص' : 'Delete Custom Role'}
                description={
                    locale === 'ar'
                        ? `هل أنت متأكد من حذف الدور "${roleToDelete?.name ?? ''}"؟`
                        : `Are you sure you want to delete "${roleToDelete?.name ?? ''}"?`
                }
                confirmLabel={t('actions.delete')}
                destructive
                onConfirm={confirmDelete}
            />
        </AdministrationLayout>
    );
}
