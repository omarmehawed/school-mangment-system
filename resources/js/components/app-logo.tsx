import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';
import { useLocale } from '@/lib/i18n';

export default function AppLogo() {
    const { school } = usePage<{ school?: { name_en?: string; name_ar?: string } | null }>().props;
    const { localized, t } = useLocale();
    const displayName = localized(school ?? undefined, 'name') || t('common.school_name_placeholder');

    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon className="size-5 fill-current text-white dark:text-black" />
            </div>
            <div className="ms-1 grid flex-1 text-start text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    {displayName}
                </span>
            </div>
        </>
    );
}
