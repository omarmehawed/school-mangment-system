import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { useEffect } from 'react';
import { LanguageSwitcher } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { useLocale } from '@/lib/i18n';

export default function AccountDisabled() {
    const { locale, t } = useLocale();

    useEffect(() => {
        setLayoutProps({
            title: t('auth.account_disabled_title'),
            description: t('auth.account_disabled_desc'),
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [locale]);

    return (
        <>
            <Head title={t('auth.account_disabled_title')} />
            <div className="mb-4 flex justify-end">
                <LanguageSwitcher />
            </div>
            <div className="space-y-4 text-center">
                <p className="text-sm text-muted-foreground">{t('auth.account_disabled_desc')}</p>
                <Button asChild className="w-full">
                    <Link href="/login">{t('auth.back_to_login')}</Link>
                </Button>
            </div>
        </>
    );
}
