import { Head, useForm, usePage } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { TimetableSubNav } from '@/components/timetable/timetable-sub-nav';
import { TimetableSectionTabs } from '@/components/timetable/timetable-section-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type GenerationReport = {
    required_periods: number;
    scheduled_periods: number;
    unscheduled_periods: number;
    unscheduled_details: Array<{
        requirement_id: number;
        class_name_en: string;
        class_name_ar: string;
        subject_name_en: string;
        subject_name_ar: string;
        missing_count: number;
        reasons: string[];
    }>;
};

type Props = {
    draftVersions: Array<{ id: number; name: string; code: string }>;
    generationReport: GenerationReport | null;
};

export default function AssistedGenerationPage({ draftVersions, generationReport }: Props) {
    const { locale, t, formatNumber } = useLocale();
    const page = usePage();
    const runDialog = useResourceDialog<unknown>();

    const initialVersionId = (() => {
        const queryIdx = page.url.indexOf('?');
        if (queryIdx !== -1) {
            const fromUrl = new URLSearchParams(page.url.slice(queryIdx + 1)).get('version_id');
            if (fromUrl && draftVersions.some((v) => String(v.id) === fromUrl)) {
                return fromUrl;
            }
        }
        return String(draftVersions[0]?.id ?? '');
    })();

    const form = useForm({
        timetable_version_id: initialVersionId,
        clear_existing: true,
    });

    useBreadcrumbs([
        { title: t('tt.section'), href: '/timetable/dashboard' },
        { title: t('navigation.tt_group_builder'), href: '/timetable/versions' },
        { title: t('tt.tabs.generator'), href: '/timetable/generator' },
    ]);

    const submitRun = (e: FormEvent) => {
        e.preventDefault();
        form.post('/timetable/generator/run', { onSuccess: () => runDialog.close() });
    };

    return (
        <>
            <Head title={t('tt.generator.title')} />
            <TimetableSectionTabs section="builder" versionId={form.data.timetable_version_id} />
            <PageHeader
                title={t('tt.generator.title')}
                description={t('tt.generator.description')}
                actions={
                    <Button type="button" onClick={() => runDialog.openCreate()} disabled={draftVersions.length === 0}>
                        <Sparkles className="me-1.5 h-4 w-4" />
                        {t('tt.generator.run')}
                    </Button>
                }
            />
            <TimetableSubNav group="builder" />

            {generationReport ? (
                <Card>
                    <CardHeader>
                        <CardTitle>{t('tt.generator.results')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 text-sm">
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="rounded border p-3">
                                <div className="text-xs text-muted-foreground">{t('tt.requirements.weekly_periods')}</div>
                                <div className="text-xl font-bold">{formatNumber(generationReport.required_periods)}</div>
                            </div>
                            <div className="rounded border p-3">
                                <div className="text-xs text-muted-foreground">{t('tt.kpi.scheduled_periods')}</div>
                                <div className="text-xl font-bold text-emerald-600">{formatNumber(generationReport.scheduled_periods)}</div>
                            </div>
                            <div className="rounded border p-3">
                                <div className="text-xs text-muted-foreground">{t('tt.kpi.unscheduled_periods')}</div>
                                <div className="text-xl font-bold text-destructive">{formatNumber(generationReport.unscheduled_periods)}</div>
                            </div>
                        </div>

                        {generationReport.unscheduled_details.length > 0 && (
                            <div className="space-y-2">
                                <h3 className="font-medium">{t('tt.generator.unscheduled_details')}</h3>
                                {generationReport.unscheduled_details.map((item) => (
                                    <div key={item.requirement_id} className="rounded border p-3 text-xs">
                                        <div className="flex items-center justify-between font-medium">
                                            <span>
                                                {locale === 'ar' ? item.class_name_ar : item.class_name_en} —{' '}
                                                {locale === 'ar' ? item.subject_name_ar : item.subject_name_en}
                                            </span>
                                            <Badge variant="destructive">{formatNumber(item.missing_count)}</Badge>
                                        </div>
                                        <ul className="mt-1 list-disc ps-4 text-muted-foreground">
                                            {item.reasons.map((r, i) => (
                                                <li key={i}>{r}</li>
                                            ))}
                                        </ul>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            ) : (
                <Card>
                    <CardContent className="py-8 text-center text-sm text-muted-foreground">{t('common.no_data')}</CardContent>
                </Card>
            )}

            <FormDialog
                open={runDialog.isOpen}
                onOpenChange={runDialog.setOpen}
                title={t('tt.generator.run')}
                submitLabel={t('tt.generator.run')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submitRun}
            >
                <FormField label={t('tt.builder.select_version')} required error={form.errors.timetable_version_id}>
                    <select className="h-9 w-full rounded-md border bg-background px-3 text-sm" value={form.data.timetable_version_id} onChange={(e) => form.setData('timetable_version_id', e.target.value)}>
                        {draftVersions.map((v) => (
                            <option key={v.id} value={v.id}>
                                {v.name} ({v.code})
                            </option>
                        ))}
                    </select>
                </FormField>
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={form.data.clear_existing} onChange={(e) => form.setData('clear_existing', e.target.checked)} />
                    <span>{t('tt.generator.clear_existing')}</span>
                </label>
            </FormDialog>
        </>
    );
}
