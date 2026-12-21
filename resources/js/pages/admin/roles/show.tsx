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

type RoleModel = {
    id: number;
    name: string;
    display_name_en: string | null;
    display_name_ar: string | null;
    description_en: string | null;
    description_ar: string | null;
    scope: string;
    is_system: boolean;
    is_protected: boolean;
    is_active: boolean;
};

type PermissionItem = {
    id: number;
    name: string;
    module: string;
    display_name_en: string | null;
    display_name_ar: string | null;
};

type AssignedUser = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    status: string;
};

type Props = {
    role: RoleModel;
    assignedPermissions: string[];
    permissionsByModule: Record<string, PermissionItem[]>;
    users: { data: AssignedUser[]; total: number };
};

export default function RolesShow({ role, assignedPermissions, permissionsByModule, users }: Props) {
    const { t, localized, enumLabel, formatNumber } = useLocale();
    const [selected, setSelected] = useState<string[]>(assignedPermissions);
    const roleLabel = localized(role, 'display_name') || role.name;
    const roleDescription = localized(role, 'description') || t('roles.show_description');

    const togglePerm = (name: string) => {
        if (role.is_protected) {
            return;
        }
        setSelected((prev) => (prev.includes(name) ? prev.filter((p) => p !== name) : [...prev, name]));
    };

    const savePermissions = () => {
        router.put(`/admin/roles/${role.id}/permissions`, { permissions: selected });
    };

    useBreadcrumbs([
        { title: t('navigation.roles'), href: '/admin/roles' },
        { title: roleLabel, href: `/admin/roles/${role.id}` },
    ]);

    return (
        <>
            <Head title={roleLabel} />

            <PageHeader
                title={roleLabel}
                description={roleDescription}
                badge={<Badge variant="outline">{enumLabel('scope', role.scope)}</Badge>}
                actions={
                    <>
                        <Button asChild variant="outline">
                            <Link href={`/admin/roles/${role.id}/edit`}>{t('actions.edit')}</Link>
                        </Button>
                        <Button variant="outline" onClick={() => router.post(`/admin/roles/${role.id}/duplicate`)}>
                            {t('actions.duplicate')}
                        </Button>
                    </>
                }
            />

            <Card>
                <CardHeader className="flex flex-row items-center justify-between">
                    <CardTitle>{t('roles.permission_matrix', { count: formatNumber(selected.length) })}</CardTitle>
                    {!role.is_protected && <Button onClick={savePermissions}>{t('actions.save')}</Button>}
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {Object.entries(permissionsByModule).map(([module, perms]) => (
                        <div key={module} className="rounded-lg border p-3">
                            <div className="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                {module.replace(/_/g, ' ')}
                            </div>
                            <div className="space-y-1.5">
                                {perms.map((p) => (
                                    <label key={p.id} className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={selected.includes(p.name)}
                                            disabled={role.is_protected}
                                            onChange={() => togglePerm(p.name)}
                                        />
                                        <span>{localized(p, 'display_name') || p.name}</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    ))}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('roles.assigned_users', { count: formatNumber(users.total) })}</CardTitle>
                </CardHeader>
                <CardContent>
                    {users.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('roles.no_users_assigned')}</p>
                    ) : (
                        <div className="space-y-2">
                            {users.data.map((u) => (
                                <div key={u.id} className="flex items-center justify-between rounded border p-2 text-sm">
                                    <div>
                                        <Link href={`/admin/users/${u.id}`} className="font-medium underline">
                                            {u.name}
                                        </Link>{' '}
                                        <LtrText className="font-mono text-xs text-muted-foreground">@{u.username}</LtrText>
                                    </div>
                                    <StatusBadge status={u.status} />
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </>
    );
}
