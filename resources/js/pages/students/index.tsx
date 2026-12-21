import { Head, Link, router, useForm } from '@inertiajs/react';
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

type StudentRow = {
    id: number;
    student_number: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
    date_of_birth: string | null;
    status: string;
    enrollments?: {
        branch?: { name_en: string; name_ar: string } | null;
        grade_level?: { name_en: string; name_ar: string } | null;
        school_class?: { name_en: string; name_ar: string } | null;
    }[];
};

type Props = {
    students: { data: StudentRow[]; total: number };
    statuses: string[];
    filters: { search: string; status: string };
};

export default function StudentsIndex({ students, statuses, filters }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<StudentRow>();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);

    const form = useForm({
        first_name_ar: '',
        last_name_ar: '',
        first_name_en: '',
        last_name_en: '',
        date_of_birth: '',
        gender: 'male',
        nationality: '',
        primary_phone: '',
        personal_email: '',
    });

    useBreadcrumbs([
        { title: t('students.section'), href: '/students' },
        { title: t('students.directory.title'), href: '/students' },
    ]);

    const studentName = (s: StudentRow): string => {
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const applyFilters = () => {
        router.get('/students', { search, status }, { preserveState: true, replace: true });
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/students', {
            onSuccess: () => {
                form.reset();
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('students.directory.title')} />
            <PageHeader
                title={t('students.directory.title')}
                description={t('students.directory.description')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline">
                            <a href="/students/export">{t('students.export.button')}</a>
                        </Button>
                        <Button asChild variant="outline">
                            <Link href="/students/import">{t('students.import.title')}</Link>
                        </Button>
                        <Button
                            onClick={() => {
                                form.reset();
                                form.clearErrors();
                                dialog.openCreate();
                            }}
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('students.directory.create')}
                        </Button>
                    </div>
                }
            />

            <div className="flex flex-wrap items-center gap-2">
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                    placeholder={t('common.search')}
                    className="max-w-xs"
                />
                <select
                    value={status}
                    onChange={(e) => {
                        setStatus(e.target.value);
                        router.get('/students', { search, status: e.target.value }, { preserveState: true, replace: true });
                    }}
                    className="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{t('common.status')}</option>
                    {statuses.map((st) => (
                        <option key={st} value={st}>
                            {enumLabel('student_status', st)}
                        </option>
                    ))}
                </select>
                <Button variant="outline" onClick={applyFilters}>
                    {t('actions.filter')}
                </Button>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('students.directory.title')} ({formatNumber(students.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {students.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        students.data.map((s) => {
                            const latest = s.enrollments?.[0];
                            return (
                                <div key={s.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2 font-medium">
                                            <Link href={`/students/${s.id}`} className="hover:underline">
                                                {studentName(s)}
                                            </Link>
                                            {s.student_number && (
                                                <LtrText className="font-mono text-xs text-muted-foreground">{s.student_number}</LtrText>
                                            )}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {latest
                                                ? `${localized(latest.branch)} · ${localized(latest.grade_level)}${latest.school_class ? ` · ${localized(latest.school_class)}` : ''}`
                                                : s.date_of_birth
                                                  ? formatDate(s.date_of_birth)
                                                  : '—'}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="outline">{enumLabel('student_status', s.status)}</Badge>
                                        <Button asChild size="sm" variant="outline">
                                            <Link href={`/students/${s.id}`}>{t('actions.view')}</Link>
                                        </Button>
                                    </div>
                                </div>
                            );
                        })
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('students.directory.create')}
                submitLabel={t('actions.create')}
                size="lg"
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
                onReset={() => form.reset()}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('staff.fields.first_name_ar')} error={form.errors.first_name_ar}>
                        <Input value={form.data.first_name_ar} onChange={(e) => form.setData('first_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.last_name_ar')} error={form.errors.last_name_ar}>
                        <Input value={form.data.last_name_ar} onChange={(e) => form.setData('last_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.first_name_en')} error={form.errors.first_name_en}>
                        <Input value={form.data.first_name_en} onChange={(e) => form.setData('first_name_en', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.last_name_en')} error={form.errors.last_name_en}>
                        <Input value={form.data.last_name_en} onChange={(e) => form.setData('last_name_en', e.target.value)} />
                    </FormField>
                    <FormField label={t('students.directory.dob')} error={form.errors.date_of_birth}>
                        <Input type="date" value={form.data.date_of_birth} onChange={(e) => form.setData('date_of_birth', e.target.value)} />
                    </FormField>
                    <FormField label={t('common.phone')} error={form.errors.primary_phone}>
                        <Input value={form.data.primary_phone} onChange={(e) => form.setData('primary_phone', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>
        </>
    );
}
