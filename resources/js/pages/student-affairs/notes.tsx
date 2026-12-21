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
type NoteRow = { id: number; title: string; record_date: string; visibility_level: string; student?: StudentOption | null };

type Props = {
    notes: { data: NoteRow[]; total: number };
    students: StudentOption[];
    visibilityLevels: string[];
};

export default function StudentAffairsNotesPage({ notes, students, visibilityLevels }: Props) {
    const { locale, t, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<NoteRow>();

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        record_type: 'general',
        title: '',
        description: '',
        record_date: new Date().toISOString().slice(0, 10),
        visibility_level: 'general_internal',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_notes'), href: '/student-affairs/notes' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/notes', {
            onSuccess: () => {
                form.reset('title', 'description');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_notes')} />
            <PageHeader
                title={t('navigation.sa_notes')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.notes.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_notes')} ({formatNumber(notes.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {notes.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        notes.data.map((n) => (
                            <div key={n.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{n.title}</span>
                                        <Badge variant="outline">{enumLabel('note_visibility', n.visibility_level)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {studentName(n.student)} · {formatDate(n.record_date)}
                                    </div>
                                </div>
                                <Button size="sm" variant="outline" onClick={() => router.patch(`/student-affairs/notes/${n.id}/archive`)}>
                                    {t('actions.archive')}
                                </Button>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('sa.notes.create')}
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
                <FormField label={t('common.title_en')} required error={form.errors.title}>
                    <Input value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                </FormField>
                <FormField label={t('common.description')} required error={form.errors.description}>
                    <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} required />
                </FormField>
                <FormField label={t('common.status')} required>
                    <select
                        value={form.data.visibility_level}
                        onChange={(e) => form.setData('visibility_level', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {visibilityLevels.map((v) => (
                            <option key={v} value={v}>
                                {enumLabel('note_visibility', v)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>
        </>
    );
}
