import { router } from '@inertiajs/react';
import { Globe } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { loadLocaleMessages } from '@/i18n/messages';
import { useLocale } from '@/lib/i18n';

export function LanguageSwitcher({ className = '' }: { className?: string }) {
    const { locale } = useLocale();
    const nextLocale = locale === 'ar' ? 'en' : 'ar';

    const handleSwitch = async () => {
        await loadLocaleMessages(nextLocale);
        router.post(
            '/locale',
            { locale: nextLocale },
            {
                preserveScroll: true,
            },
        );
    };

    return (
        <Button
            type="button"
            variant="outline"
            size="sm"
            onClick={() => void handleSwitch()}
            className={className}
            data-test="language-switcher"
        >
            <Globe className="size-4" />
            <span>{nextLocale === 'ar' ? 'العربية' : 'English'}</span>
        </Button>
    );
}
