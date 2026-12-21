import { Head, useForm } from '@inertiajs/react';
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

type PersonOption = { id: number; first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null };
type MeetingRow = {
    id: number;
    meeting_number: string;
    meeting_date: string;
    meeting_time: string;
    meeting_location: string;
    meeting_purpose: string;
    status: string;
    student?: PersonOption | null;
    guardian?: PersonOption | null;
};

type Props = {
    meetings: { data: MeetingRow[]; total: number };
    students: PersonOption[];
    guardians: PersonOption[];
};

export default function ParentMeetingsPage({ meetings, students, guardians }: Props) {
    const { locale, t, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<MeetingRow>();

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        guardian_id: String(guardians[0]?.id ?? ''),
        meeting_date: new Date().toISOString().slice(0, 10),
        meeting_time: '11:00',
        meeting_location: '',
        meeting_purpose: '',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_meetings'), href: '/student-affairs/meetings' },
    ]);

    const personName = (p?: PersonOption | null): string => {
        if (!p) return '—';
        const ar = `${p.first_name_ar ?? ''} ${p.last_name_ar ?? ''}`.trim();
        const en = `${p.first_name_en ?? ''} ${p.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/meetings', {
            onSuccess: () => {
                form.reset('meeting_location', 'meeting_purpose');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_meetings')} />
            <PageHeader
                title={t('navigation.sa_meetings')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.meetings.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_meetings')} ({formatNumber(meetings.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {meetings.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        meetings.data.map((m) => (
                            <div key={m.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{m.meeting_number}</LtrText>
                                        <span>{personName(m.student)}</span>
                                        <Badge variant="outline">{m.status}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {personName(m.guardian)} · {formatDate(m.meeting_date)} {m.meeting_time.slice(0, 5)} · {m.meeting_purpose}
                                    </div>
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('sa.meetings.create')}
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
                <FormField label={t('students.guardians.title')} required>
                    <select
                        value={form.data.guardian_id}
                        onChange={(e) => form.setData('guardian_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {guardians.map((g) => (
                            <option key={g.id} value={g.id}>
                                {personName(g)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.start_date')} required>
                        <Input type="date" value={form.data.meeting_date} onChange={(e) => form.setData('meeting_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('staff.availability.start_time')} required>
                        <Input type="time" value={form.data.meeting_time} onChange={(e) => form.setData('meeting_time', e.target.value)} required />
                    </FormField>
                </div>
                <FormField label={t('common.address')} required>
                    <Input value={form.data.meeting_location} onChange={(e) => form.setData('meeting_location', e.target.value)} required />
                </FormField>
                <FormField label={t('common.description')} required>
                    <Input value={form.data.meeting_purpose} onChange={(e) => form.setData('meeting_purpose', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
