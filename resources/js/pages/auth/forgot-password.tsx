import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { useEffect } from 'react';
import InputError from '@/components/input-error';
import { LanguageSwitcher } from '@/components/language-switcher';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useLocale } from '@/lib/i18n';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    const { locale, t } = useLocale();

    useEffect(() => {
        setLayoutProps({
            title: t('auth.forgot_password_title'),
            description: t('auth.forgot_password_desc'),
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [locale]);

    return (
        <>
            <Head title={t('auth.forgot_password_title')} />
            <div className="mb-4 flex justify-end">
                <LanguageSwitcher />
            </div>

            {status && <div className="mb-4 text-center text-sm font-medium text-green-600">{status}</div>}

            <div className="space-y-6">
                <Form {...email.form()}>
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">{t('auth.email_address')}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="off"
                                    autoFocus
                                    placeholder={t('auth.email_placeholder')}
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="my-6 flex items-center justify-start">
                                <Button className="w-full" disabled={processing} data-test="email-password-reset-link-button">
                                    {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                    {t('auth.send_reset_link')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="flex items-center justify-center gap-1 text-center text-sm text-muted-foreground">
                    <span>{t('auth.or_return_to')}</span>
                    <TextLink href={login()}>{t('auth.login_title')}</TextLink>
                </div>
            </div>
        </>
    );
}
