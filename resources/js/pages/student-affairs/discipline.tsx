import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type StudentOption = { id: number; first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null };
type ActionRow = {
    id: number;
    action_date: string;
    reason: string;
    status: string;
    student?: StudentOption | null;
    action_type?: { name_en: string; name_ar: string } | null;
};

type Props = {
    actions: { data: ActionRow[]; total: number };
    actionTypes: { id: number; name_en: string; name_ar: string }[];
    students: StudentOption[];
    canApprove: boolean;
};

export default function DisciplinePage({ actions, actionTypes, students, canApprove }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<ActionRow>();

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        action_type_id: String(actionTypes[0]?.id ?? ''),
        action_date: new Date().toISOString().slice(0, 10),
        description: '',
        reason: '',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_discipline'), href: '/student-affairs/discipline' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/discipline', {
            onSuccess: () => {
                form.reset('description', 'reason');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_discipline')} />
            <PageHeader
                title={t('navigation.sa_discipline')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.discipline.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_discipline')} ({formatNumber(actions.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {actions.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        actions.data.map((a) => (
                            <div key={a.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{studentName(a.student)}</span>
                                        <Badge variant="secondary">{localized(a.action_type)}</Badge>
                                        <Badge variant="outline">{enumLabel('disciplinary_status', a.status)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {formatDate(a.action_date)} · {a.reason}
                                    </div>
                                </div>
                                {canApprove && a.status === 'proposed' && (
                                    <Button size="sm" onClick={() => router.patch(`/student-affairs/discipline/${a.id}/approve`)}>
                                        {t('staff.leave.approve')}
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
                title={t('sa.discipline.create')}
                submitLabel={t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
            >
                <FormField label={t('students.directory.title')} required>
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
                <FormField label={t('common.type')} required>
                    <select
                        value={form.data.action_type_id}
                        onChange={(e) => form.setData('action_type_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {actionTypes.map((at) => (
                            <option key={at.id} value={at.id}>
                                {localized(at)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.description')} required error={form.errors.description}>
                    <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} required />
                </FormField>
                <FormField label={t('students.applications.reason')} required error={form.errors.reason}>
                    <Input value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
