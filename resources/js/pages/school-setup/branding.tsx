import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Branding = {
    main_logo_path: string | null;
    alt_logo_path: string | null;
    light_logo_path: string | null;
    dark_logo_path: string | null;
    favicon_path: string | null;
    login_logo_path: string | null;
    primary_color: string;
    secondary_color: string;
    accent_color: string;
    background_color: string;
    sidebar_color: string;
    header_color: string;
    font_en: string;
    font_ar: string;
};

type Props = {
    school: { name_en: string; name_ar: string };
    branding: Branding;
    approvedFontsEn: string[];
    approvedFontsAr: string[];
};

const LOGO_SLOTS = ['main_logo', 'alt_logo', 'light_logo', 'dark_logo', 'favicon', 'login_logo'] as const;

export default function SchoolBrandingPage({ school, branding, approvedFontsEn, approvedFontsAr }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, put, processing, errors } = useForm({
        primary_color: branding.primary_color,
        secondary_color: branding.secondary_color,
        accent_color: branding.accent_color,
        background_color: branding.background_color,
        sidebar_color: branding.sidebar_color,
        header_color: branding.header_color,
        font_en: branding.font_en,
        font_ar: branding.font_ar,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put('/school-setup/branding');
    };

    const uploadLogo = (slot: string, file: File | undefined) => {
        if (!file) return;
        router.post('/school-setup/branding/logo', { slot, file }, { forceFormData: true });
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: locale === 'ar' ? 'هوية المدرسة' : 'School Branding', href: '/school-setup/branding' },
    ]);

    return (
        <>
            <Head title={locale === 'ar' ? 'هوية المدرسة' : 'School Branding'} />

            <PageHeader
                title={locale === 'ar' ? 'هوية المدرسة والألوان' : 'School Branding & Theme'}
                description={locale === 'ar' ? 'إدارة الشعارات والألوان والخطوط ومعاينة المظهر' : 'Configure logos, brand color tokens, typography, and live theme previews'}
                actions={
                    <Button variant="outline" onClick={() => router.post('/school-setup/branding/reset')}>
                        {t('actions.reset')}
                    </Button>
                }
            />

            <div className="grid gap-6 lg:grid-cols-2">
                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader>
                            <CardTitle>{locale === 'ar' ? 'الألوان والخطوط' : 'Colors & Typography'}</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            {(
                                [
                                    ['primary_color', 'Primary Color'],
                                    ['secondary_color', 'Secondary Color'],
                                    ['accent_color', 'Accent Color'],
                                    ['background_color', 'Background Color'],
                                    ['sidebar_color', 'Sidebar Color'],
                                    ['header_color', 'Header Color'],
                                ] as const
                            ).map(([key, label]) => (
                                <FormField key={key} label={label} error={errors[key]}>
                                    <div className="flex items-center gap-2">
                                        <input
                                            type="color"
                                            value={data[key]}
                                            onChange={(e) => setData(key, e.target.value)}
                                            className="h-9 w-12 cursor-pointer rounded border"
                                        />
                                        <Input value={data[key]} onChange={(e) => setData(key, e.target.value)} />
                                    </div>
                                </FormField>
                            ))}

                            <FormField label={t('school_setup.branding.english_font')}>
                                <select
                                    value={data.font_en}
                                    onChange={(e) => setData('font_en', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {approvedFontsEn.map((f) => (
                                        <option key={f} value={f}>
                                            {f}
                                        </option>
                                    ))}
                                </select>
                            </FormField>

                            <FormField label={t('school_setup.branding.arabic_font')}>
                                <select
                                    value={data.font_ar}
                                    onChange={(e) => setData('font_ar', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {approvedFontsAr.map((f) => (
                                        <option key={f} value={f}>
                                            {f}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                        </CardContent>
                    </Card>

                    <Button type="submit" disabled={processing}>
                        {t('actions.save')}
                    </Button>
                </form>

                <div className="space-y-4">
                    <Card>
                        <CardHeader>
                            <CardTitle>{locale === 'ar' ? 'الشعارات' : 'Logo Assets (Public Storage)'}</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 sm:grid-cols-2">
                            {LOGO_SLOTS.map((slot) => (
                                <div key={slot} className="rounded-md border p-3 text-xs">
                                    <div className="mb-1.5 font-medium capitalize">{slot.replace('_', ' ')}</div>
                                    <input
                                        type="file"
                                        accept=".png,.jpg,.jpeg,.webp,.ico"
                                        onChange={(e) => uploadLogo(slot, e.target.files?.[0])}
                                        className="w-full text-xs"
                                    />
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    {/* Live Theme Preview */}
                    <Card>
                        <CardHeader>
                            <CardTitle>{locale === 'ar' ? 'معاينة الهوية' : 'Live Branding Preview'}</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 sm:grid-cols-2">
                            {['Login', 'Administration', 'Teacher', 'Student', 'Parent'].map((preview) => (
                                <div key={preview} className="overflow-hidden rounded-md border text-xs">
                                    <div
                                        className="px-3 py-2 font-semibold text-white"
                                        style={{ backgroundColor: data.primary_color }}
                                    >
                                        {locale === 'ar' ? school.name_ar : school.name_en} — {preview}
                                    </div>
                                    <div className="flex items-center gap-2 p-3" style={{ backgroundColor: data.background_color }}>
                                        <span className="inline-block size-4 rounded-full" style={{ backgroundColor: data.secondary_color }} />
                                        <span className="inline-block size-4 rounded-full" style={{ backgroundColor: data.accent_color }} />
                                        <span className="text-muted-foreground">{data.font_en} / {data.font_ar}</span>
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
