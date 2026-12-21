import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { useEffect } from 'react';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import InputError from '@/components/input-error';
import { LanguageSwitcher } from '@/components/language-switcher';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useLocale } from '@/lib/i18n';
import { store } from '@/routes/password/confirm';

export default function ConfirmPassword() {
    const { locale, t } = useLocale();

    useEffect(() => {
        setLayoutProps({
            title: t('auth.confirm_password_title'),
            description: t('auth.confirm_password_desc'),
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [locale]);

    return (
        <>
            <Head title={t('auth.confirm_password_title')} />
            <div className="mb-4 flex justify-end">
                <LanguageSwitcher />
            </div>

            <PasskeyVerify
                routes={{
                    options: confirmOptions(),
                    submit: confirmStore(),
                }}
                label={t('actions.confirm')}
                loadingLabel={t('common.loading')}
                separator={t('auth.or_you_can')}
            />

            <Form {...store.form()} resetOnSuccess={['password']}>
                {({ processing, errors }) => (
                    <div className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="password">{t('auth.password')}</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                placeholder={t('auth.password')}
                                autoComplete="current-password"
                                autoFocus
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="flex items-center">
                            <Button className="w-full" disabled={processing} data-test="confirm-password-button">
                                {processing && <Spinner />}
                                {t('auth.confirm_password_button')}
                            </Button>
                        </div>
                    </div>
                )}
            </Form>
        </>
    );
}
