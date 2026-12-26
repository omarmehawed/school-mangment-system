import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { isLocaleLoaded, loadLocaleMessages, messages, type LocaleCode } from '@/i18n/messages';

export type { LocaleCode };

export type SchoolLocalizationProps = {
    timezone?: string;
    date_format?: string;
    time_format?: string;
    week_start_day?: number;
    number_format?: string;
    currency_code?: string;
};

type TranslationParams = Record<string, string | number>;

function interpolate(template: string, params?: TranslationParams): string {
    if (!params) {
        return template;
    }

    return template.replace(/\{(\w+)\}/g, (match, key: string) => {
        const value = params[key];
        return value !== undefined ? String(value) : match;
    });
}

/**
 * Resolves a bilingual record field (`name_ar` / `name_en`, `display_name_ar` / `display_name_en`, etc.)
 * with automatic fallback to the other language or plain field.
 */
export function resolveLocalizedField<T extends Record<string, unknown>>(
    item: T | null | undefined,
    locale: LocaleCode,
    field = 'name',
): string {
    if (!item) {
        return '';
    }

    const primary = item[`${field}_${locale}`];
    if (typeof primary === 'string' && primary.trim() !== '') {
        return primary;
    }

    const fallbackLocale: LocaleCode = locale === 'ar' ? 'en' : 'ar';
    const secondary = item[`${field}_${fallbackLocale}`];
    if (typeof secondary === 'string' && secondary.trim() !== '') {
        return secondary;
    }

    const plain = item[field];
    return typeof plain === 'string' ? plain : '';
}

export function useLocale() {
    const page = usePage<{
        locale?: LocaleCode;
        direction?: 'ltr' | 'rtl';
        school?: {
            name_en?: string;
            name_ar?: string;
            branding?: {
                primary_color?: string;
                secondary_color?: string;
                accent_color?: string;
            } | null;
            localization?: SchoolLocalizationProps | null;
        } | null;
    }>();

    const locale: LocaleCode = page.props.locale === 'ar' ? 'ar' : 'en';
    const direction: 'ltr' | 'rtl' = locale === 'ar' ? 'rtl' : 'ltr';
    const [, setLocaleVersion] = useState(0);

    useEffect(() => {
        if (!isLocaleLoaded(locale)) {
            void loadLocaleMessages(locale).then(() => setLocaleVersion((v) => v + 1));
        }
    }, [locale]);
    const branding = page.props.school?.branding;
    const localization = page.props.school?.localization;

    useEffect(() => {
        document.documentElement.lang = locale;
        document.documentElement.dir = direction;
        if (branding?.primary_color) {
            document.documentElement.style.setProperty('--brand-primary', branding.primary_color);
        }
        if (branding?.secondary_color) {
            document.documentElement.style.setProperty('--brand-secondary', branding.secondary_color);
        }
        if (branding?.accent_color) {
            document.documentElement.style.setProperty('--brand-accent', branding.accent_color);
        }
    }, [locale, direction, branding?.primary_color, branding?.secondary_color, branding?.accent_color]);

    const t = (key: string, params?: TranslationParams): string => {
        const template = messages[locale][key] ?? messages.en[key] ?? key;
        return interpolate(template, params);
    };

    const tPlural = (baseKey: string, count: number, params?: TranslationParams): string => {
        const suffix = count === 0 ? 'zero' : count === 1 ? 'one' : 'other';
        const fullKey = `${baseKey}_${suffix}`;
        const fallbackKey = `${baseKey}_other`;
        const template =
            messages[locale][fullKey] ??
            messages[locale][fallbackKey] ??
            messages.en[fullKey] ??
            messages.en[fallbackKey] ??
            fullKey;

        return interpolate(template, { count, ...params });
    };

    const localized = <T extends Record<string, unknown>>(item: T | null | undefined, field = 'name'): string =>
        resolveLocalizedField(item, locale, field);

    const numberingSystem = localization?.number_format === 'arabic_indic' ? 'arab' : 'latn';
    const intlLocale = locale === 'ar' ? `ar-EG-u-nu-${numberingSystem}` : 'en-US';
    const timeZone = localization?.timezone || undefined;

    const formatNumber = (value: number): string => new Intl.NumberFormat(intlLocale).format(value);

    const formatCurrency = (value: number, currency?: string): string =>
        new Intl.NumberFormat(intlLocale, {
            style: 'currency',
            currency: currency ?? localization?.currency_code ?? 'EGP',
        }).format(value);

    const formatDate = (value: string | Date): string =>
        new Intl.DateTimeFormat(intlLocale, {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            timeZone,
        }).format(typeof value === 'string' ? new Date(value) : value);

    const formatTime = (value: string | Date): string =>
        new Intl.DateTimeFormat(intlLocale, {
            hour: '2-digit',
            minute: '2-digit',
            hour12: localization?.time_format !== 'H:i',
            timeZone,
        }).format(typeof value === 'string' ? new Date(value) : value);

    const formatDateTime = (value: string | Date): string =>
        new Intl.DateTimeFormat(intlLocale, {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: localization?.time_format !== 'H:i',
            timeZone,
        }).format(typeof value === 'string' ? new Date(value) : value);

    const enumLabel = (group: string, value: string): string => t(`enums.${group}.${value}`);

    return {
        locale,
        direction,
        isRtl: direction === 'rtl',
        t,
        tPlural,
        localized,
        enumLabel,
        formatNumber,
        formatCurrency,
        formatDate,
        formatTime,
        formatDateTime,
        localization,
    };
}
