import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AdministrationLayout from '@/layouts/administration/layout';
import { useLocale } from '@/lib/i18n';

type OfferingRow = {
    id: number;
    offering_type: string;
    status: string;
    academic_year?: { name_en: string; name_ar: string };
    branch?: { name_en: string; name_ar: string };
    grade_level?: { name_en: string; name_ar: string };
    subject?: { name_en: string; name_ar: string; code: string };
};

type Props = {
    offerings: { data: OfferingRow[]; total: number };
    academicYears: { id: number; name_en: string; name_ar: string }[];
    branches: { id: number; name_en: string; name_ar: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string }[];
    subjects: { id: number; name_en: string; name_ar: string; code: string }[];
    offeringTypes: string[];
};

export default function SubjectOfferingsPage({ offerings, academicYears, branches, gradeLevels, subjects, offeringTypes }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing } = useForm({
        academic_year_id: String(academicYears[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        subject_id: String(subjects[0]?.id ?? ''),
        offering_type: 'required',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/subject-offerings');
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Subject Offerings', href: '/academic/subject-offerings' }]}>
            <Head title="Subject Offerings" />
            <PageHeader
                title={locale === 'ar' ? 'إتاحة المواد الدراسية' : 'Subject Offerings'}
                description={locale === 'ar' ? 'ربط المواد بالصفوف والفروع والسنوات الدراسية' : 'Assign subjects to an academic year, branch, and available grade level'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Offerings ({offerings.total})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {offerings.data.map((o) => (
                            <div key={o.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{o.subject ? (locale === 'ar' ? o.subject.name_ar : o.subject.name_en) : ''}</span>
                                        <Badge variant="outline">{o.offering_type}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {o.academic_year?.name_en} · {o.branch?.name_en} · {o.grade_level?.name_en}
                                    </div>
                                </div>
                                <StatusBadge status={o.status} />
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Create Offering</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Academic Year" required>
                                <select
                                    value={data.academic_year_id}
                                    onChange={(e) => setData('academic_year_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {academicYears.map((y) => (
                                        <option key={y.id} value={y.id}>
                                            {y.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Branch" required>
                                <select
                                    value={data.branch_id}
                                    onChange={(e) => setData('branch_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>
                                            {b.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Grade Level" required>
                                <select
                                    value={data.grade_level_id}
                                    onChange={(e) => setData('grade_level_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {gradeLevels.map((g) => (
                                        <option key={g.id} value={g.id}>
                                            {g.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Subject" required>
                                <select
                                    value={data.subject_id}
                                    onChange={(e) => setData('subject_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {subjects.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.name_en} ({s.code})
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Offering Type">
                                <select
                                    value={data.offering_type}
                                    onChange={(e) => setData('offering_type', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {offeringTypes.map((ot) => (
                                        <option key={ot} value={ot}>
                                            {ot}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <Button type="submit" disabled={processing} className="w-full">
                                {t('actions.create')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AdministrationLayout>
    );
}
