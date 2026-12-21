import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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

type Props = {
    role: RoleModel;
    scopes: string[];
};

export default function RolesEdit({ role, scopes }: Props) {
    const { t, localized, enumLabel } = useLocale();
    const roleLabel = localized(role, 'display_name') || role.name;
    const { data, setData, put, processing, errors } = useForm({
        name: role.name,
        display_name_en: role.display_name_en ?? role.name,
        display_name_ar: role.display_name_ar ?? '',
        description_en: role.description_en ?? '',
        description_ar: role.description_ar ?? '',
        scope: role.scope,
        is_active: role.is_active,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put(`/admin/roles/${role.id}`);
    };

    useBreadcrumbs([
        { title: t('navigation.roles'), href: '/admin/roles' },
        { title: roleLabel, href: `/admin/roles/${role.id}` },
        { title: t('actions.edit'), href: `/admin/roles/${role.id}/edit` },
    ]);

    return (
        <>
            <Head title={`${t('roles.edit')} — ${roleLabel}`} />

            <PageHeader title={t('roles.edit')} description={t('roles.edit_description')} />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-3xl flex-col gap-5">
                <div className="grid gap-4 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="name">{t('roles.internal_name')}</Label>
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            disabled={role.is_system}
                            required
                        />
                        <InputError message={errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="scope">{t('roles.scope')}</Label>
                        <select
                            id="scope"
                            value={data.scope}
                            onChange={(e) => setData('scope', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {scopes.map((s) => (
                                <option key={s} value={s}>
                                    {enumLabel('scope', s)}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="display_name_en">{t('common.name_en')}</Label>
                        <Input
                            id="display_name_en"
                            value={data.display_name_en}
                            onChange={(e) => setData('display_name_en', e.target.value)}
                            required
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="display_name_ar">{t('common.name_ar')}</Label>
                        <Input
                            id="display_name_ar"
                            dir="rtl"
                            value={data.display_name_ar}
                            onChange={(e) => setData('display_name_ar', e.target.value)}
                            required
                        />
                    </div>
                </div>

                {!role.is_protected && (
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={data.is_active}
                            onChange={(e) => setData('is_active', e.target.checked)}
                        />
                        <span>{t('roles.is_active')}</span>
                    </label>
                )}

                <div className="flex gap-3">
                    <Button type="submit" disabled={processing}>
                        {t('actions.save')}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={`/admin/roles/${role.id}`}>{t('actions.cancel')}</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
