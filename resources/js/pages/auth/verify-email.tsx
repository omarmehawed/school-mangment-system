import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { useEffect } from 'react';
import { LanguageSwitcher } from '@/components/language-switcher';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useLocale } from '@/lib/i18n';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    const { locale, t } = useLocale();

    useEffect(() => {
        setLayoutProps({
            title: t('auth.verify_email_title'),
            description: t('auth.verify_email_desc'),
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [locale]);

    return (
        <>
            <Head title={t('auth.verify_email_title')} />
            <div className="mb-4 flex justify-end">
                <LanguageSwitcher />
            </div>

            {status === 'verification-link-sent' && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">{t('auth.verify_email_sent')}</div>
            )}

            <Form {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <Button disabled={processing} variant="secondary">
                            {processing && <Spinner />}
                            {t('auth.resend_verification')}
                        </Button>

                        <TextLink href={logout()} className="mx-auto block text-sm">
                            {t('actions.log_out')}
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}
