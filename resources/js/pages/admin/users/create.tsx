import { Head, Link, useForm } from '@inertiajs/react';
import { Shield } from 'lucide-react';
import { useMemo } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { DirectPermissionsPicker, type PermissionOptionItem } from '@/components/shared/direct-permissions-picker';
import { PageHeader } from '@/components/shared/page-header';
import { RolePermissionsInfoButton, type RoleWithPermissionsInfo } from '@/components/shared/role-permissions-info-modal';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    roles: RoleWithPermissionsInfo[];
    availablePermissions: PermissionOptionItem[];
    statuses: string[];
};

export default function UsersCreate({ roles, availablePermissions = [], statuses }: Props) {
    const { t, locale, localized, enumLabel } = useLocale();
    const isAr = locale === 'ar';

    const { data, setData, post, processing, errors } = useForm({
        name: '',
        username: '',
        email: '',
        phone: '',
        preferred_locale: 'ar',
        status: 'active',
        password: '',
        password_confirmation: '',
        must_change_password: true,
        roles: [] as string[],
        direct_permissions: [] as string[],
    });

    const toggleRole = (roleName: string) => {
        setData('roles', data.roles.includes(roleName) ? data.roles.filter((r) => r !== roleName) : [...data.roles, roleName]);
    };

    const inheritedPermissions = useMemo(() => {
        const set = new Set<string>();
        for (const r of roles) {
            if (data.roles.includes(r.name)) {
                for (const p of r.permissions ?? []) set.add(p);
            }
        }
        return Array.from(set);
    }, [roles, data.roles]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/admin/users');
    };

    useBreadcrumbs([
        { title: t('navigation.users'), href: '/admin/users' },
        { title: t('users.create'), href: '/admin/users/create' },
    ]);

    return (
        <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={t('users.create')} />

            <PageHeader title={t('users.create')} description={t('users.create_description')} />

            <form onSubmit={submit} className="flex flex-col gap-5">
                <Card className="bg-white">
                    <CardContent className="space-y-4 p-5">
                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="name">{t('auth.full_name')}</Label>
                                <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="username">{t('users.username')}</Label>
                                <Input id="username" value={data.username} onChange={(e) => setData('username', e.target.value)} required />
                                <InputError message={errors.username} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">{t('common.email')}</Label>
                                <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="phone">{t('common.phone')}</Label>
                                <Input id="phone" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                                <InputError message={errors.phone} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="preferred_locale">{t('users.preferred_locale')}</Label>
                                <select
                                    id="preferred_locale"
                                    value={data.preferred_locale}
                                    onChange={(e) => setData('preferred_locale', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="ar">{t('dashboard.lang_ar')}</option>
                                    <option value="en">{t('dashboard.lang_en')}</option>
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="status">{t('common.status')}</Label>
                                <select
                                    id="status"
                                    value={data.status}
                                    onChange={(e) => setData('status', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {statuses.map((s) => (
                                        <option key={s} value={s}>
                                            {enumLabel('status', s)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password">{t('auth.password')}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                />
                                <InputError message={errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">{t('auth.confirm_password')}</Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    value={data.password_confirmation}
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    required
                                />
                            </div>
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={data.must_change_password}
                                onChange={(e) => setData('must_change_password', e.target.checked)}
                            />
                            <span>{t('users.must_change_password')}</span>
                        </label>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardHeader className="pb-2">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Shield className="size-4 text-primary" />
                            {isAr ? 'الأدوار والصلاحيات الإضافية المباشرة' : 'Roles & External / Direct Extra Permissions'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-5">
                        <div className="grid gap-2">
                            <Label>{t('users.assign_roles')}</Label>
                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 md:grid-cols-3">
                                {roles.map((r) => (
                                    <div
                                        key={r.id}
                                        className="flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-xs hover:bg-slate-50"
                                    >
                                        <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-2">
                                            <input
                                                type="checkbox"
                                                checked={data.roles.includes(r.name)}
                                                onChange={() => toggleRole(r.name)}
                                            />
                                            <span className="truncate font-medium">
                                                {localized(r, 'display_name') || r.name}
                                            </span>
                                        </label>
                                        <RolePermissionsInfoButton role={r} availablePermissions={availablePermissions} />
                                    </div>
                                ))}
                            </div>
                            <InputError message={errors.roles} />
                        </div>

                        <div className="space-y-2 border-t pt-4">
                            <Label>
                                {isAr
                                    ? 'صلاحيات إضافية خارج الدور (تُمنح مباشرة لهذا المستخدم)'
                                    : 'External / Direct Extra Permissions'}
                            </Label>
                            <DirectPermissionsPicker
                                permissions={availablePermissions}
                                inheritedPermissions={inheritedPermissions}
                                directPermissions={data.direct_permissions}
                                onChange={(next) => setData('direct_permissions', next)}
                            />
                            <InputError message={errors.direct_permissions} />
                        </div>
                    </CardContent>
                </Card>

                <div className="flex flex-wrap gap-3">
                    <Button type="submit" disabled={processing}>
                        {t('users.create')}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href="/admin/users">{t('actions.cancel')}</Link>
                    </Button>
                </div>
            </form>
        </div>
    );
}
