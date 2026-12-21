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

type StudentOption = { id: number; student_number: string | null; first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null };
type CaseRow = {
    id: number;
    case_number: string;
    title: string;
    priority: string;
    status: string;
    student?: StudentOption | null;
    case_type?: { name_en: string; name_ar: string } | null;
};

type Props = {
    cases: { data: CaseRow[]; total: number };
    caseTypes: { id: number; name_en: string; name_ar: string }[];
    students: StudentOption[];
};

export default function StudentAffairsCasesPage({ cases, caseTypes, students }: Props) {
    const { locale, t, localized, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog<CaseRow>();

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        case_type_id: String(caseTypes[0]?.id ?? ''),
        title: '',
        description: '',
        priority: 'normal',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_cases'), href: '/student-affairs/cases' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/cases', {
            onSuccess: () => {
                form.reset('title', 'description');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_cases')} />
            <PageHeader
                title={t('navigation.sa_cases')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.cases.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_cases')} ({formatNumber(cases.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {cases.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        cases.data.map((c) => (
                            <div key={c.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{c.case_number}</LtrText>
                                        <span>{c.title}</span>
                                        <Badge variant="outline">{enumLabel('case_status', c.status)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {studentName(c.student)} · {localized(c.case_type)}
                                    </div>
                                </div>
                                {c.status === 'open' && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            router.patch(`/student-affairs/cases/${c.id}/status`, {
                                                status: 'resolved',
                                                note: 'Resolved',
                                            })
                                        }
                                    >
                                        {enumLabel('case_status', 'resolved')}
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
                title={t('sa.cases.create')}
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
                        value={form.data.case_type_id}
                        onChange={(e) => form.setData('case_type_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {caseTypes.map((ct) => (
                            <option key={ct.id} value={ct.id}>
                                {localized(ct)}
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
            </FormDialog>
        </>
    );
}
