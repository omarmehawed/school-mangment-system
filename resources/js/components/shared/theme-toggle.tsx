import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';
import { useLocale } from '@/lib/i18n';

export function ThemeToggle() {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const { t } = useLocale();
    const isDark = resolvedAppearance === 'dark';

    return (
        <Button
            type="button"
            variant="outline"
            size="icon"
            onClick={() => updateAppearance(isDark ? 'light' : 'dark')}
            aria-label={isDark ? t('common.theme_light') : t('common.theme_dark')}
            title={isDark ? t('common.theme_light') : t('common.theme_dark')}
            className="size-8"
            data-test="theme-toggle"
        >
            {isDark ? <Sun className="size-4" /> : <Moon className="size-4" />}
        </Button>
    );
}
