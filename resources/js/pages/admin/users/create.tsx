import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { useLocale } from '@/lib/i18n';

type RoleOption = {
    id: number;
    name: string;
    display_name_en: string | null;
    display_name_ar: string | null;
    is_protected: boolean;
};

type Props = {
    roles: RoleOption[];
    statuses: string[];
};

export default function UsersCreate({ roles, statuses }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        username: '',
        email: '',
        phone: '',
        preferred_locale: 'en',
        status: 'active',
        password: '',
        password_confirmation: '',
        must_change_password: true,
        roles: [] as string[],
    });

    const toggleRole = (roleName: string) => {
        setData(
            'roles',
            data.roles.includes(roleName)
                ? data.roles.filter((r) => r !== roleName)
                : [...data.roles, roleName],
        );
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/admin/users');
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: t('users'), href: '/admin/users' },
                { title: t('createUser'), href: '/admin/users/create' },
            ]}
        >
            <Head title={t('createUser')} />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4 md:p-6">
                <h1 className="text-2xl font-semibold">{t('createUser')}</h1>

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="name">{locale === 'ar' ? 'الاسم الكامل' : 'Full Name'}</Label>
                        <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                        <InputError message={errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="username">{locale === 'ar' ? 'اسم المستخدم' : 'Username'}</Label>
                        <Input id="username" value={data.username} onChange={(e) => setData('username', e.target.value)} required />
                        <InputError message={errors.username} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="email">{locale === 'ar' ? 'البريد الإلكتروني (اختياري)' : 'Email (Optional)'}</Label>
                        <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                        <InputError message={errors.email} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="phone">{locale === 'ar' ? 'رقم الهاتف (اختياري)' : 'Phone (Optional)'}</Label>
                        <Input id="phone" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                        <InputError message={errors.phone} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="preferred_locale">{locale === 'ar' ? 'اللغة المفضلة' : 'Preferred Language'}</Label>
                        <select
                            id="preferred_locale"
                            value={data.preferred_locale}
                            onChange={(e) => setData('preferred_locale', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="en">English (LTR)</option>
                            <option value="ar">العربية (RTL)</option>
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="status">{t('status')}</Label>
                        <select
                            id="status"
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="password">{t('password')}</Label>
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
                        <Label htmlFor="password_confirmation">{t('confirmPassword')}</Label>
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
                    <span>
                        {locale === 'ar'
                            ? 'إلزام المستخدم بتغيير كلمة المرور عند أول تسجيل دخول'
                            : 'Require password change on first login'}
                    </span>
                </label>

                <div className="grid gap-2">
                    <Label>{locale === 'ar' ? 'الأدوار الأولية' : 'Initial Roles'}</Label>
                    <div className="grid grid-cols-1 gap-2 rounded-lg border p-3 sm:grid-cols-2 md:grid-cols-3">
                        {roles.map((r) => (
                            <label key={r.id} className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={data.roles.includes(r.name)}
                                    onChange={() => toggleRole(r.name)}
                                />
                                <span>{locale === 'ar' ? (r.display_name_ar ?? r.name) : (r.display_name_en ?? r.name)}</span>
                            </label>
                        ))}
                    </div>
                </div>

                <div className="flex gap-3">
                    <Button type="submit" disabled={processing}>
                        {t('createUser')}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href="/admin/users">{t('cancel')}</Link>
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
