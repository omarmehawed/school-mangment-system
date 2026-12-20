import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { LanguageSwitcher } from '@/components/language-switcher';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useLocale } from '@/lib/i18n';

export default function ChangePassword() {
    const { t } = useLocale();
    const { data, setData, put, processing, errors } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put('/password/force-change');
    };

    return (
        <>
            <Head title={t('changePasswordTitle')} />
            <div className="mb-4 flex justify-end">
                <LanguageSwitcher />
            </div>

            <form onSubmit={submit} className="flex flex-col gap-4">
                <p className="text-sm text-muted-foreground">{t('changePasswordDesc')}</p>

                <div className="grid gap-2">
                    <Label htmlFor="current_password">{t('currentPassword')}</Label>
                    <PasswordInput
                        id="current_password"
                        value={data.current_password}
                        onChange={(e) => setData('current_password', e.target.value)}
                        required
                    />
                    <InputError message={errors.current_password} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="password">{t('newPassword')}</Label>
                    <PasswordInput
                        id="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        required
                    />
                    <InputError message={errors.password} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="password_confirmation">{t('confirmPassword')}</Label>
                    <PasswordInput
                        id="password_confirmation"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        required
                    />
                    <InputError message={errors.password_confirmation} />
                </div>

                <Button type="submit" disabled={processing} className="mt-2 w-full">
                    {t('updatePassword')}
                </Button>
            </form>
        </>
    );
}

ChangePassword.layout = {
    title: 'Change Password',
    description: 'Update your account password to continue',
};
