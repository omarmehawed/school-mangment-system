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
type GuardianOption = { id: number; first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null; primary_phone: string };
type SummonsRow = {
    id: number;
    summons_number: string;
    summons_reason: string;
    scheduled_date: string;
    scheduled_time: string;
    location: string;
    summons_status: string;
    student?: StudentOption | null;
};

type Props = {
    summons: { data: SummonsRow[]; total: number };
    students: StudentOption[];
    guardians: GuardianOption[];
};

export default function ParentSummonsPage({ summons, students, guardians }: Props) {
    const { locale, t, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<SummonsRow>();

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        guardian_ids: guardians[0] ? [guardians[0].id] : ([] as number[]),
        summons_reason: '',
        scheduled_date: new Date().toISOString().slice(0, 10),
        scheduled_time: '10:00',
        location: '',
        contact_method: 'phone_call',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_summons'), href: '/student-affairs/summons' },
    ]);

    const personName = (p?: { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null } | null): string => {
        if (!p) return '—';
        const ar = `${p.first_name_ar ?? ''} ${p.last_name_ar ?? ''}`.trim();
        const en = `${p.first_name_en ?? ''} ${p.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/summons', {
            onSuccess: () => {
                form.reset('summons_reason', 'location');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_summons')} />
            <PageHeader
                title={t('navigation.sa_summons')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.summons.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_summons')} ({formatNumber(summons.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {summons.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        summons.data.map((s) => (
                            <div key={s.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{s.summons_number}</LtrText>
                                        <span>{personName(s.student)}</span>
                                        <Badge variant="outline">{enumLabel('summons_status', s.summons_status)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {formatDate(s.scheduled_date)} · {s.scheduled_time.slice(0, 5)} · {s.location} · {s.summons_reason}
                                    </div>
                                </div>
                                {s.summons_status === 'scheduled' && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.patch(`/student-affairs/summons/${s.id}/status`, { summons_status: 'attended' })}
                                    >
                                        {enumLabel('summons_status', 'attended')}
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
                title={t('sa.summons.create')}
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
                                {personName(s)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('students.guardians.title')} required error={form.errors.guardian_ids}>
                    <div className="max-h-32 space-y-1 overflow-y-auto rounded border p-2 text-xs">
                        {guardians.map((g) => (
                            <label key={g.id} className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.guardian_ids.includes(g.id)}
                                    onChange={() =>
                                        form.setData(
                                            'guardian_ids',
                                            form.data.guardian_ids.includes(g.id)
                                                ? form.data.guardian_ids.filter((id) => id !== g.id)
                                                : [...form.data.guardian_ids, g.id],
                                        )
                                    }
                                />
                                <span>
                                    {personName(g)} ({g.primary_phone})
                                </span>
                            </label>
                        ))}
                    </div>
                </FormField>
                <FormField label={t('students.applications.reason')} required error={form.errors.summons_reason}>
                    <Input value={form.data.summons_reason} onChange={(e) => form.setData('summons_reason', e.target.value)} required />
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.start_date')} required>
                        <Input type="date" value={form.data.scheduled_date} onChange={(e) => form.setData('scheduled_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('staff.availability.start_time')} required>
                        <Input type="time" value={form.data.scheduled_time} onChange={(e) => form.setData('scheduled_time', e.target.value)} required />
                    </FormField>
                </div>
                <FormField label={t('common.address')} required error={form.errors.location}>
                    <Input value={form.data.location} onChange={(e) => form.setData('location', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
