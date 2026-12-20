import { Head, Link } from '@inertiajs/react';
import { LanguageSwitcher } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { useLocale } from '@/lib/i18n';

export default function AccountDisabled() {
    const { t } = useLocale();

    return (
        <>
            <Head title={t('accountDisabledTitle')} />
            <div className="mb-4 flex justify-end">
                <LanguageSwitcher />
            </div>
            <div className="space-y-4 text-center">
                <p className="text-sm text-muted-foreground">{t('accountDisabledDesc')}</p>
                <Button asChild className="w-full">
                    <Link href="/login">{t('backToLogin')}</Link>
                </Button>
            </div>
        </>
    );
}

AccountDisabled.layout = {
    title: 'Account Disabled',
    description: 'This account cannot access the system',
};
