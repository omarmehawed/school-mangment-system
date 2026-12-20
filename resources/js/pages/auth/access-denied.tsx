import { Head, Link } from '@inertiajs/react';
import { LanguageSwitcher } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { useLocale } from '@/lib/i18n';

export default function AccessDenied() {
    const { t } = useLocale();

    return (
        <>
            <Head title={t('accessDeniedTitle')} />
            <div className="mb-4 flex justify-end">
                <LanguageSwitcher />
            </div>
            <div className="space-y-4 text-center">
                <p className="text-sm text-muted-foreground">{t('accessDeniedDesc')}</p>
                <Button asChild className="w-full">
                    <Link href="/dashboard">{t('backToDashboard')}</Link>
                </Button>
            </div>
        </>
    );
}

AccessDenied.layout = {
    title: 'Access Denied',
    description: '403 Forbidden',
};
