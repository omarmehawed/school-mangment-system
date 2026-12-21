import { ar } from '@/i18n/ar';
import { en, type TranslationKey } from '@/i18n/en';

export type LocaleCode = 'en' | 'ar';
export type { TranslationKey };

export const messages: Record<LocaleCode, Record<string, string>> = {
    en,
    ar,
};
