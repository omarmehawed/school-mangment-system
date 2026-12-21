import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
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

type StudentOption = {
    id: number;
    student_number: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
};

type AppRow = {
    id: number;
    application_number: string;
    application_date: string;
    status: string;
    student?: StudentOption | null;
    admission_period?: { name_en: string; name_ar: string } | null;
    branch?: { name_en: string; name_ar: string } | null;
    requested_grade_level?: { name_en: string; name_ar: string } | null;
};

type Props = {
    applications: { data: AppRow[]; total: number };
    students: StudentOption[];
    periods: { id: number; name_en: string; name_ar: string; status: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string }[];
    statuses: string[];
    filters: { status: string; admission_period_id: string };
};

export default function AdmissionApplicationsPage({ applications, students, periods, gradeLevels, statuses, filters }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const createDialog = useResourceDialog<AppRow>();
    const [rejectingApp, setRejectingApp] = useState<AppRow | null>(null);

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        admission_period_id: String(periods[0]?.id ?? ''),
        requested_grade_level_id: String(gradeLevels[0]?.id ?? ''),
        application_source: 'walk_in',
        status: 'submitted',
    });

    const rejectForm = useForm({ status: 'rejected', reason: '' });

    useBreadcrumbs([
        { title: t('students.section'), href: '/students' },
        { title: t('students.applications.title'), href: '/students/applications' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submitCreate = (e: FormEvent) => {
        e.preventDefault();
        form.post('/students/applications', {
            onSuccess: () => createDialog.close(),
        });
    };

    const submitReject = (e: FormEvent) => {
        e.preventDefault();
        if (!rejectingApp) return;
        rejectForm.patch(`/students/applications/${rejectingApp.id}/transition`, {
            onSuccess: () => {
                rejectForm.reset('reason');
                setRejectingApp(null);
            },
        });
    };

    return (
        <>
            <Head title={t('students.applications.title')} />
            <PageHeader
                title={t('students.applications.title')}
                description={t('students.applications.description')}
                actions={
                    <Button onClick={() => createDialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('students.applications.create')}
                    </Button>
                }
            />

            <div className="flex flex-wrap gap-2">
                <select
                    value={filters.status}
                    onChange={(e) => router.get('/students/applications', { ...filters, status: e.target.value }, { preserveState: true, replace: true })}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{t('common.status')}</option>
                    {statuses.map((st) => (
                        <option key={st} value={st}>
                            {enumLabel('admission_status', st)}
                        </option>
                    ))}
                </select>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('students.applications.title')} ({formatNumber(applications.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {applications.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        applications.data.map((app) => (
                            <div key={app.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{app.application_number}</LtrText>
                                        <span>{studentName(app.student)}</span>
                                        <Badge variant="outline">{enumLabel('admission_status', app.status)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {localized(app.admission_period)} · {localized(app.branch)} · {localized(app.requested_grade_level)} ·{' '}
                                        {formatDate(app.application_date)}
                                    </div>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    {['submitted', 'under_review', 'pending_documents', 'waitlisted'].includes(app.status) && (
                                        <>
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    router.patch(`/students/applications/${app.id}/transition`, {
                                                        status: 'accepted',
                                                        reason: 'Accepted',
                                                    })
                                                }
                                            >
                                                {t('students.applications.accept')}
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="destructive"
                                                onClick={() => {
                                                    rejectForm.reset('reason');
                                                    setRejectingApp(app);
                                                }}
                                            >
                                                {t('students.applications.reject')}
                                            </Button>
                                        </>
                                    )}
                                    {app.status === 'accepted' && (
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            onClick={() => router.post(`/students/applications/${app.id}/register`)}
                                        >
                                            {t('students.applications.register')}
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={createDialog.isOpen}
                onOpenChange={createDialog.setOpen}
                title={t('students.applications.create')}
                submitLabel={t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submitCreate}
            >
                <FormField label={t('students.directory.title')} required error={form.errors.student_id}>
                    <select
                        value={form.data.student_id}
                        onChange={(e) => form.setData('student_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {students.map((s) => (
                            <option key={s.id} value={s.id}>
                                {studentName(s)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('students.periods.title')} required error={form.errors.admission_period_id}>
                    <select
                        value={form.data.admission_period_id}
                        onChange={(e) => form.setData('admission_period_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {periods.map((p) => (
                            <option key={p.id} value={p.id}>
                                {localized(p)} ({enumLabel('admission_period_status', p.status)})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('navigation.grade_levels')} required error={form.errors.requested_grade_level_id}>
                    <select
                        value={form.data.requested_grade_level_id}
                        onChange={(e) => form.setData('requested_grade_level_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {gradeLevels.map((g) => (
                            <option key={g.id} value={g.id}>
                                {localized(g)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <FormDialog
                open={rejectingApp !== null}
                onOpenChange={(open) => {
                    if (!open) setRejectingApp(null);
                }}
                title={t('students.applications.reject')}
                description={rejectingApp?.application_number}
                submitLabel={t('students.applications.reject')}
                size="sm"
                processing={rejectForm.processing}
                isDirty={rejectForm.isDirty}
                onSubmit={submitReject}
            >
                <FormField label={t('students.applications.reason')} required error={rejectForm.errors.reason}>
                    <Input value={rejectForm.data.reason} onChange={(e) => rejectForm.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
