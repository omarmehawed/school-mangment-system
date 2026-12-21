import { Head } from '@inertiajs/react';
import AppearanceTabs from '@/components/appearance-tabs';
import Heading from '@/components/heading';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { edit as editAppearance } from '@/routes/appearance';

export default function Appearance() {
    const { t } = useLocale();

    useBreadcrumbs([
        { title: t('settings.title'), href: '/settings/profile' },
        { title: t('settings.appearance_title'), href: editAppearance() },
    ]);

    return (
        <>
            <Head title={t('settings.appearance_title')} />

            <h1 className="sr-only">{t('settings.appearance_title')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('settings.appearance_title')}
                    description={t('settings.appearance_desc')}
                />
                <AppearanceTabs />
            </div>
        </>
    );
}
