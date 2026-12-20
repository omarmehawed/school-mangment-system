import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { useLocale } from '@/lib/i18n';
import type { User } from '@/types';

type Props = {
    targetUser: User;
    statuses: string[];
};

export default function UsersEdit({ targetUser, statuses }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, put, processing, errors } = useForm({
        name: targetUser.name,
        username: targetUser.username,
        email: targetUser.email ?? '',
        phone: targetUser.phone ?? '',
        preferred_locale: targetUser.preferred_locale ?? 'en',
        status: targetUser.status,
        must_change_password: Boolean(targetUser.must_change_password),
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put(`/admin/users/${targetUser.id}`);
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: t('users'), href: '/admin/users' },
                { title: targetUser.name, href: `/admin/users/${targetUser.id}` },
                { title: t('edit'), href: `/admin/users/${targetUser.id}/edit` },
            ]}
        >
            <Head title={`${t('editUser')} — ${targetUser.name}`} />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-3xl flex-col gap-5 p-4 md:p-6">
                <h1 className="text-2xl font-semibold">{t('editUser')}</h1>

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
                        <Label htmlFor="email">{locale === 'ar' ? 'البريد الإلكتروني' : 'Email'}</Label>
                        <Input id="email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                        <InputError message={errors.email} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="phone">{locale === 'ar' ? 'الهاتف' : 'Phone'}</Label>
                        <Input id="phone" value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                        <InputError message={errors.phone} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="preferred_locale">{locale === 'ar' ? 'اللغة المفضلة' : 'Preferred Language'}</Label>
                        <select
                            id="preferred_locale"
                            value={data.preferred_locale}
                            onChange={(e) => setData('preferred_locale', e.target.value as 'en' | 'ar')}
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
                </div>

                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={data.must_change_password}
                        onChange={(e) => setData('must_change_password', e.target.checked)}
                    />
                    <span>{locale === 'ar' ? 'إلزام بتغيير كلمة المرور' : 'Must change password on next login'}</span>
                </label>

                <div className="flex gap-3">
                    <Button type="submit" disabled={processing}>
                        {t('save')}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={`/admin/users/${targetUser.id}`}>{t('cancel')}</Link>
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
