import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { useLocale } from '@/lib/i18n';

type PermissionItem = {
    id: number;
    name: string;
    module: string;
    display_name_en: string | null;
    display_name_ar: string | null;
};

type Props = {
    permissionsByModule: Record<string, PermissionItem[]>;
    scopes: string[];
};

export default function RolesCreate({ permissionsByModule, scopes }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        display_name_en: '',
        display_name_ar: '',
        description_en: '',
        description_ar: '',
        scope: 'school_wide',
        is_active: true,
        permissions: [] as string[],
    });

    const togglePerm = (name: string) => {
        setData(
            'permissions',
            data.permissions.includes(name)
                ? data.permissions.filter((p) => p !== name)
                : [...data.permissions, name],
        );
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/admin/roles');
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: t('roles'), href: '/admin/roles' },
                { title: t('createRole'), href: '/admin/roles/create' },
            ]}
        >
            <Head title={t('createRole')} />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-4xl flex-col gap-5 p-4 md:p-6">
                <h1 className="text-2xl font-semibold">{t('createRole')}</h1>

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="name">System Key (English)</Label>
                        <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                        <InputError message={errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="scope">Scope</Label>
                        <select
                            id="scope"
                            value={data.scope}
                            onChange={(e) => setData('scope', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {scopes.map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="display_name_en">Display Name (English)</Label>
                        <Input
                            id="display_name_en"
                            value={data.display_name_en}
                            onChange={(e) => setData('display_name_en', e.target.value)}
                            required
                        />
                        <InputError message={errors.display_name_en} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="display_name_ar">Display Name (Arabic)</Label>
                        <Input
                            id="display_name_ar"
                            dir="rtl"
                            value={data.display_name_ar}
                            onChange={(e) => setData('display_name_ar', e.target.value)}
                            required
                        />
                        <InputError message={errors.display_name_ar} />
                    </div>
                </div>

                {/* Permission Matrix */}
                <div className="space-y-4">
                    <h2 className="text-lg font-medium">{locale === 'ar' ? 'مصفوفة الصلاحيات' : 'Permission Matrix'}</h2>
                    <div className="grid gap-4 md:grid-cols-2">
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
                                                checked={data.permissions.includes(p.name)}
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
                    </div>
                </div>

                <div className="flex gap-3">
                    <Button type="submit" disabled={processing}>
                        {t('createRole')}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href="/admin/roles">{t('cancel')}</Link>
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
