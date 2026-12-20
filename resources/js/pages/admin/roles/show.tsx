import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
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
    const { locale, t } = useLocale();
    const [selected, setSelected] = useState<string[]>(assignedPermissions);

    const togglePerm = (name: string) => {
        if (role.is_protected) {
            return;
        }
        setSelected((prev) => (prev.includes(name) ? prev.filter((p) => p !== name) : [...prev, name]));
    };

    const savePermissions = () => {
        router.put(`/admin/roles/${role.id}/permissions`, { permissions: selected });
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: t('roles'), href: '/admin/roles' },
                { title: role.name, href: `/admin/roles/${role.id}` },
            ]}
        >
            <Head title={role.name} />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            {locale === 'ar' ? (role.display_name_ar ?? role.name) : (role.display_name_en ?? role.name)}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {locale === 'ar' ? role.description_ar : role.description_en}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button asChild variant="outline">
                            <Link href={`/admin/roles/${role.id}/edit`}>{t('edit')}</Link>
                        </Button>
                        <Button variant="outline" onClick={() => router.post(`/admin/roles/${role.id}/duplicate`)}>
                            {t('duplicate')}
                        </Button>
                    </div>
                </div>

                {/* Permission Matrix */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>
                            {locale === 'ar' ? 'مصفوفة الصلاحيات' : 'Permission Matrix'} ({selected.length})
                        </CardTitle>
                        {!role.is_protected && <Button onClick={savePermissions}>{t('save')}</Button>}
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
                                            <span>
                                                {locale === 'ar' ? (p.display_name_ar ?? p.name) : (p.display_name_en ?? p.name)}
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                {/* Role Users */}
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {locale === 'ar' ? 'المستخدمون المعينون لهذا الدور' : 'Assigned Users'} ({users.total})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {users.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">No users currently assigned to this role.</p>
                        ) : (
                            <div className="space-y-2">
                                {users.data.map((u) => (
                                    <div key={u.id} className="flex items-center justify-between rounded border p-2 text-sm">
                                        <div>
                                            <Link href={`/admin/users/${u.id}`} className="font-medium underline">
                                                {u.name}
                                            </Link>{' '}
                                            <span className="font-mono text-xs text-muted-foreground">@{u.username}</span>
                                        </div>
                                        <Badge variant="outline">{u.status}</Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
