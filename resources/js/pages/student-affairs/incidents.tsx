import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type StudentOption = { id: number; first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null };
type IncidentRow = {
    id: number;
    incident_number: string;
    incident_date: string;
    location: string;
    severity: string;
    status: string;
    category?: { name_en: string; name_ar: string } | null;
    students: StudentOption[];
};

type Props = {
    incidents: { data: IncidentRow[]; total: number };
    categories: { id: number; name_en: string; name_ar: string }[];
    students: StudentOption[];
};

export default function BehavioralIncidentsPage({ incidents, categories, students }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<IncidentRow>();

    const form = useForm({
        incident_category_id: String(categories[0]?.id ?? ''),
        incident_date: new Date().toISOString().slice(0, 10),
        location: '',
        description: '',
        severity: 'medium',
        is_restricted: false,
        student_ids: [] as number[],
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_incidents'), href: '/student-affairs/incidents' },
    ]);

    const studentName = (s: StudentOption): string => {
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/incidents', {
            onSuccess: () => {
                form.reset('location', 'description', 'student_ids');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_incidents')} />
            <PageHeader
                title={t('navigation.sa_incidents')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.incidents.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_incidents')} ({formatNumber(incidents.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {incidents.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        incidents.data.map((inc) => (
                            <div key={inc.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{inc.incident_number}</LtrText>
                                        <span>{localized(inc.category)}</span>
                                        <Badge variant="outline">{enumLabel('incident_status', inc.status)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {formatDate(inc.incident_date)} · {inc.location} · {inc.students.map(studentName).join(', ')}
                                    </div>
                                </div>
                                {inc.status === 'reported' && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.patch(`/student-affairs/incidents/${inc.id}/status`, { status: 'under_review' })}
                                    >
                                        {enumLabel('incident_status', 'under_review')}
                                    </Button>
                                )}
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('sa.incidents.create')}
                submitLabel={t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
            >
                <FormField label={t('common.type')} required>
                    <select
                        value={form.data.incident_category_id}
                        onChange={(e) => form.setData('incident_category_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {categories.map((c) => (
                            <option key={c.id} value={c.id}>
                                {localized(c)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.start_date')} required>
                    <Input type="date" value={form.data.incident_date} onChange={(e) => form.setData('incident_date', e.target.value)} required />
                </FormField>
                <FormField label={t('common.address')} required error={form.errors.location}>
                    <Input value={form.data.location} onChange={(e) => form.setData('location', e.target.value)} required />
                </FormField>
                <FormField label={t('common.description')} required error={form.errors.description}>
                    <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} required />
                </FormField>
                <div className="max-h-36 space-y-1 overflow-y-auto rounded border p-2 text-xs">
                    {students.map((s) => (
                        <label key={s.id} className="flex items-center gap-2">
                            <input
                                type="checkbox"
                                checked={form.data.student_ids.includes(s.id)}
                                onChange={() =>
                                    form.setData(
                                        'student_ids',
                                        form.data.student_ids.includes(s.id)
                                            ? form.data.student_ids.filter((id) => id !== s.id)
                                            : [...form.data.student_ids, s.id],
                                    )
                                }
                            />
                            <span>{studentName(s)}</span>
                        </label>
                    ))}
                </div>
            </FormDialog>
        </>
    );
}
