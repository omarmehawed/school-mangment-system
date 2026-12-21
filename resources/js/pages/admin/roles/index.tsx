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
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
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
    const { t, localized, enumLabel, formatNumber } = useLocale();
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
            header: t('roles.role'),
            cell: ({ row }) => (
                <div>
                    <div className="font-medium">{localized(row.original, 'display_name') || row.original.name}</div>
                    <LtrText className="font-mono text-xs text-muted-foreground">{row.original.name}</LtrText>
                </div>
            ),
        },
        {
            accessorKey: 'scope',
            header: t('roles.scope'),
            cell: ({ row }) => <Badge variant="outline">{enumLabel('scope', row.original.scope)}</Badge>,
        },
        {
            id: 'type',
            header: t('roles.type'),
            cell: ({ row }) =>
                row.original.is_protected ? (
                    <Badge>{t('roles.protected')}</Badge>
                ) : row.original.is_system ? (
                    <Badge variant="secondary">{t('roles.system')}</Badge>
                ) : (
                    <Badge variant="outline">{t('roles.custom')}</Badge>
                ),
        },
        {
            accessorKey: 'users_count',
            header: t('roles.users_count'),
            cell: ({ row }) => formatNumber(row.original.users_count),
        },
        {
            accessorKey: 'permissions_count',
            header: t('roles.permissions_count'),
            cell: ({ row }) => formatNumber(row.original.permissions_count),
        },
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

    useBreadcrumbs([
        { title: t('navigation.groups.administration'), href: '/admin/users' },
        { title: t('navigation.roles'), href: '/admin/roles' },
    ]);

    return (
        <>
            <Head title={t('roles.title')} />

            <PageHeader
                title={t('roles.title')}
                description={t('roles.description')}
                actions={
                    <Button asChild>
                        <Link href="/admin/roles/create">{t('roles.create')}</Link>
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
                            placeholder={t('roles.search_placeholder')}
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
                title={t('roles.delete_title')}
                description={t('roles.delete_confirm', {
                    name: localized(roleToDelete, 'display_name') || roleToDelete?.name || '',
                })}
                confirmLabel={t('actions.delete')}
                destructive
                onConfirm={confirmDelete}
            />
        </>
    );
}
