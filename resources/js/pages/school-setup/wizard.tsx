import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

const STEPS = [
    { id: 1, en: 'Welcome', ar: 'مرحباً' },
    { id: 2, en: 'School Information', ar: 'بيانات المدرسة' },
    { id: 3, en: 'Branding', ar: 'الهوية البصرية' },
    { id: 4, en: 'Branches', ar: 'الفروع' },
    { id: 5, en: 'Localization', ar: 'اللغة والمنطقة' },
    { id: 6, en: 'Academic Year', ar: 'السنة الدراسية' },
    { id: 7, en: 'Academic Terms', ar: 'الفصول الدراسية' },
    { id: 8, en: 'Working Days', ar: 'أيام العمل' },
    { id: 9, en: 'Grading', ar: 'التقييم' },
    { id: 10, en: 'Attendance', ar: 'الحضور' },
    { id: 11, en: 'Optional Modules', ar: 'الوحدات الاختيارية' },
    { id: 12, en: 'Review', ar: 'المراجعة' },
    { id: 13, en: 'Complete', ar: 'إتمام الإعداد' },
];

type Props = {
    school: {
        name_en: string;
        name_ar: string;
        classification: string;
        email: string | null;
        primary_phone: string | null;
        wizard_current_step: number;
        setup_completed_at: string | null;
        branding?: { primary_color: string; secondary_color: string; accent_color: string } | null;
        localization?: { default_locale: string; timezone: string; currency_code: string } | null;
    };
    availableModules: { key: string; name_en: string; name_ar: string }[];
};

export default function SetupWizardPage({ school, availableModules }: Props) {
    const { locale, t } = useLocale();
    const [step, setStep] = useState<number>(Math.min(Math.max(school.wizard_current_step || 1, 1), 13));
    const [nameEn, setNameEn] = useState(school.name_en);
    const [nameAr, setNameAr] = useState(school.name_ar);
    const [email, setEmail] = useState(school.email ?? '');
    const [primaryColor, setPrimaryColor] = useState(school.branding?.primary_color ?? '#1d4ed8');
    const [timezone, setTimezone] = useState(school.localization?.timezone ?? 'Africa/Cairo');
    const [currency, setCurrency] = useState(school.localization?.currency_code ?? 'EGP');
    const [yearCode, setYearCode] = useState('AY-2026-27');
    const [yearStart, setYearStart] = useState('2026-09-01');
    const [yearEnd, setYearEnd] = useState('2027-06-30');
    const [selectedModules, setSelectedModules] = useState<string[]>([]);

    const buildPayload = (): Record<string, string | string[]> => {
        if (step === 2) return { name_en: nameEn, name_ar: nameAr, email };
        if (step === 3) return { primary_color: primaryColor };
        if (step === 5) return { timezone, currency_code: currency };
        if (step === 6) {
            return {
                code: yearCode,
                name_en: '2026-2027',
                name_ar: '2026-2027',
                start_date: yearStart,
                end_date: yearEnd,
            };
        }
        if (step === 11) return { enabled_modules: selectedModules };
        return {};
    };

    const saveAndContinue = (nextStep: number) => {
        router.post(
            '/school-setup/wizard/step',
            { step, payload: buildPayload() },
            {
                preserveScroll: true,
                onSuccess: () => setStep(nextStep),
            },
        );
    };

    const completeWizard = () => {
        router.post('/school-setup/wizard/complete');
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: locale === 'ar' ? 'معالج الإعداد الأولي' : 'Setup Wizard', href: '/school-setup/wizard' },
    ]);

    return (
        <>
            <Head title={locale === 'ar' ? 'معالج الإعداد الأولي' : 'Initial School Setup Wizard'} />

            <PageHeader
                title={locale === 'ar' ? 'معالج الإعداد الأولي للمدرسة' : 'Initial School Setup Wizard'}
                description={`Step ${step} of 13 — ${locale === 'ar' ? STEPS[step - 1].ar : STEPS[step - 1].en}`}
                badge={school.setup_completed_at ? <Badge>Completed</Badge> : <Badge variant="outline">In Progress</Badge>}
            />

            {/* Step Indicator */}
            <div className="flex flex-wrap gap-1.5">
                {STEPS.map((s) => (
                    <button
                        key={s.id}
                        type="button"
                        onClick={() => setStep(s.id)}
                        className={`rounded-md border px-2.5 py-1 text-xs ${
                            s.id === step ? 'bg-primary text-primary-foreground' : 'bg-background text-muted-foreground hover:bg-muted'
                        }`}
                    >
                        {s.id}. {locale === 'ar' ? s.ar : s.en}
                    </button>
                ))}
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>{locale === 'ar' ? STEPS[step - 1].ar : STEPS[step - 1].en}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    {step === 1 && (
                        <p className="text-sm text-muted-foreground">
                            {locale === 'ar'
                                ? 'مرحباً بك في معالج تهيئة المدرسة. يمكنك حفظ المسودة في أي خطوة والمتابعة لاحقاً.'
                                : 'Welcome to the School Setup Wizard. Your progress is persisted on every step and can be resumed at any time.'}
                        </p>
                    )}

                    {step === 2 && (
                        <div className="grid gap-4 md:grid-cols-2">
                            <FormField label={t('common.name_en')} required>
                                <Input value={nameEn} onChange={(e) => setNameEn(e.target.value)} />
                            </FormField>
                            <FormField label={t('common.name_ar')} required>
                                <Input dir="rtl" value={nameAr} onChange={(e) => setNameAr(e.target.value)} />
                            </FormField>
                            <FormField label={t('common.email')}>
                                <Input type="email" value={email} onChange={(e) => setEmail(e.target.value)} />
                            </FormField>
                        </div>
                    )}

                    {step === 3 && (
                        <FormField label={t('school_setup.branding.primary_color')}>
                            <div className="flex items-center gap-2">
                                <input type="color" value={primaryColor} onChange={(e) => setPrimaryColor(e.target.value)} className="h-9 w-12 rounded border" />
                                <Input value={primaryColor} onChange={(e) => setPrimaryColor(e.target.value)} className="max-w-xs" />
                            </div>
                        </FormField>
                    )}

                    {step === 5 && (
                        <div className="grid gap-4 md:grid-cols-2">
                            <FormField label={t('school_setup.localization.timezone')}>
                                <Input value={timezone} onChange={(e) => setTimezone(e.target.value)} />
                            </FormField>
                            <FormField label={t('school_setup.localization.currency_code')}>
                                <Input value={currency} onChange={(e) => setCurrency(e.target.value)} />
                            </FormField>
                        </div>
                    )}

                    {step === 6 && (
                        <div className="grid gap-4 md:grid-cols-3">
                            <FormField label={t('school_setup.academic_years.code')}>
                                <Input value={yearCode} onChange={(e) => setYearCode(e.target.value)} />
                            </FormField>
                            <FormField label={t('common.start_date')}>
                                <Input type="date" value={yearStart} onChange={(e) => setYearStart(e.target.value)} />
                            </FormField>
                            <FormField label={t('common.end_date')}>
                                <Input type="date" value={yearEnd} onChange={(e) => setYearEnd(e.target.value)} />
                            </FormField>
                        </div>
                    )}

                    {step === 11 && (
                        <div className="grid gap-2 sm:grid-cols-2 md:grid-cols-3">
                            {availableModules.map((m) => (
                                <label key={m.key} className="flex items-center gap-2 rounded border p-2.5 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={selectedModules.includes(m.key)}
                                        onChange={() =>
                                            setSelectedModules((prev) =>
                                                prev.includes(m.key) ? prev.filter((k) => k !== m.key) : [...prev, m.key],
                                            )
                                        }
                                    />
                                    <span>{locale === 'ar' ? m.name_ar : m.name_en}</span>
                                </label>
                            ))}
                        </div>
                    )}

                    {step === 12 && (
                        <div className="space-y-1 text-sm">
                            <div><strong>School:</strong> {nameEn} / {nameAr}</div>
                            <div><strong>Primary Color:</strong> {primaryColor}</div>
                            <div><strong>Timezone / Currency:</strong> {timezone} / {currency}</div>
                            <div><strong>Academic Year:</strong> {yearCode} ({yearStart} → {yearEnd})</div>
                        </div>
                    )}

                    {[4, 7, 8, 9, 10].includes(step) && (
                        <p className="text-sm text-muted-foreground">
                            Defaults are initialized and ready. You can save draft progress here and refine detailed settings anytime from School Setup menus.
                        </p>
                    )}

                    {step === 13 && (
                        <div className="space-y-3">
                            <p className="text-sm text-muted-foreground">
                                Click below to mark the initial school setup as complete and activate your school installation.
                            </p>
                            <Button onClick={completeWizard}>Complete School Setup</Button>
                        </div>
                    )}

                    <div className="flex items-center justify-between border-t pt-4">
                        <Button type="button" variant="outline" disabled={step === 1} onClick={() => setStep(step - 1)}>
                            Previous
                        </Button>
                        <div className="flex gap-2">
                            <Button type="button" variant="outline" onClick={() => saveAndContinue(step)}>
                                Save Draft
                            </Button>
                            {step < 13 && (
                                <Button type="button" onClick={() => saveAndContinue(step + 1)}>
                                    Save & Next
                                </Button>
                            )}
                        </div>
                    </div>
                </CardContent>
            </Card>
        </>
    );
}
