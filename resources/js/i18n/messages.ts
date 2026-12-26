import type { TranslationKey } from '@/i18n/en';

export type LocaleCode = 'en' | 'ar';
export type { TranslationKey };

export const messages: Record<LocaleCode, Record<string, string>> = {
    en: {},
    ar: {},
};

const loadedLocales = new Set<LocaleCode>();
const inFlight = new Map<LocaleCode, Promise<void>>();

/**
 * Lazily loads only the requested locale bundle via Vite code-splitting
 * and caches it in memory so `useLocale().t(...)` remains 100% synchronous
 * with zero flash of untranslated keys.
 */
export async function loadLocaleMessages(locale: LocaleCode): Promise<void> {
    if (loadedLocales.has(locale)) {
        return;
    }

    const existing = inFlight.get(locale);
    if (existing) {
        return existing;
    }

    const promise = (async () => {
        if (locale === 'ar') {
            const mod = await import('@/i18n/ar');
            messages.ar = mod.ar;
        } else {
            const mod = await import('@/i18n/en');
            messages.en = mod.en;
        }
        loadedLocales.add(locale);
    })();

    inFlight.set(locale, promise);
    try {
        await promise;
    } finally {
        inFlight.delete(locale);
    }
}

export function isLocaleLoaded(locale: LocaleCode): boolean {
    return loadedLocales.has(locale);
}
