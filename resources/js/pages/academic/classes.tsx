import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AdministrationLayout from '@/layouts/administration/layout';
import { useLocale } from '@/lib/i18n';

type ClassRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    section_name: string;
    capacity: number;
    status: string;
    academic_year?: { name_en: string };
    branch?: { name_en: string };
    grade_level?: { name_en: string };
};

type Props = {
    classes: { data: ClassRow[]; total: number };
    academicYears: { id: number; name_en: string }[];
    branches: { id: number; name_en: string }[];
    gradeLevels: { id: number; name_en: string; code: string; default_capacity: number }[];
};

export default function AcademicClassesPage({ classes, academicYears, branches, gradeLevels }: Props) {
    const { locale, t } = useLocale();
    const [sectionsText, setSectionsText] = useState('A, B, C');
    const { data, setData, post, processing } = useForm({
        academic_year_id: String(academicYears[0]?.id ?? ''),
        branch_id: String(branches[0]?.id ?? ''),
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        capacity: 30,
    });

    const submitBulk = (e: FormEvent) => {
        e.preventDefault();
        const sections = sectionsText
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean);
        router.post('/academic/classes/bulk', { ...data, sections });
    };

    void post;

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Academic Classes', href: '/academic/classes' }]}>
            <Head title="Academic Classes & Bulk Generation" />
            <PageHeader
                title={locale === 'ar' ? 'الفصول الدراسية والشعب' : 'Academic Classes & Sections'}
                description={locale === 'ar' ? 'مجموعات الطلاب حسب السنة والفرع والصف (منفصلة عن القاعات الفيزيائية)' : 'Student section groups per academic year, branch, and grade level (independent from physical classrooms)'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Academic Classes ({classes.total})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {classes.data.map((c) => (
                            <div key={c.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{locale === 'ar' ? c.name_ar : c.name_en}</span>
                                        <Badge variant="outline">{c.code}</Badge>
                                        <Badge variant="secondary">Cap: {c.capacity}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {c.academic_year?.name_en} · {c.branch?.name_en} · {c.grade_level?.name_en}
                                    </div>
                                </div>
                                <StatusBadge status={c.status} />
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Bulk Generate Sections</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submitBulk} className="space-y-3">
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
                            <FormField label="Sections (comma-separated)" required>
                                <Input value={sectionsText} onChange={(e) => setSectionsText(e.target.value)} placeholder="A, B, C" />
                            </FormField>
                            <FormField label="Default Capacity" required>
                                <Input type="number" min={1} value={data.capacity} onChange={(e) => setData('capacity', Number(e.target.value))} />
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
