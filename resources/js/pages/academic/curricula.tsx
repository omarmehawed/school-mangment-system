import { Head, useForm } from '@inertiajs/react';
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

type CurriculumRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    status: string;
    versions: {
        id: number;
        version_number: string;
        version_name: string;
        status: string;
        units: {
            id: number;
            name_en: string;
            name_ar: string;
            code: string;
            objectives: { id: number; name_en: string; name_ar: string }[];
        }[];
    }[];
};

type Props = {
    curricula: CurriculumRow[];
    stages: { id: number; name_en: string; name_ar: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string }[];
    subjects: { id: number; name_en: string; name_ar: string }[];
};

export default function CurriculaPage({ curricula, stages, gradeLevels, subjects }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        educational_stage_id: String(stages[0]?.id ?? ''),
        grade_level_id: String(gradeLevels[0]?.id ?? ''),
        subject_id: String(subjects[0]?.id ?? ''),
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/curricula', { onSuccess: () => reset('name_en', 'name_ar', 'code') });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Curricula & Units', href: '/academic/curricula' }]}>
            <Head title="Curricula, Versions, Units & Objectives" />
            <PageHeader
                title={locale === 'ar' ? 'المناهج والإصدارات والوحدات والأهداف' : 'Curricula, Versions, Units & Learning Objectives'}
                description={locale === 'ar' ? 'هيكلة المناهج وإصداراتها التاريخية ووحداتها وأهداف التعلم' : 'Versioned curricula with nested units and learning objectives'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-4 lg:col-span-2">
                    {curricula.map((c) => (
                        <Card key={c.id}>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base">
                                    {locale === 'ar' ? c.name_ar : c.name_en} <Badge variant="outline">{c.code}</Badge>
                                </CardTitle>
                                <StatusBadge status={c.status} />
                            </CardHeader>
                            <CardContent className="space-y-3 text-sm">
                                {c.versions.map((v) => (
                                    <div key={v.id} className="rounded border p-3">
                                        <div className="flex items-center justify-between font-medium">
                                            <span>
                                                v{v.version_number} — {v.version_name}
                                            </span>
                                            <StatusBadge status={v.status} />
                                        </div>
                                        {v.units.length > 0 && (
                                            <ul className="mt-2 space-y-1 text-xs text-muted-foreground">
                                                {v.units.map((u) => (
                                                    <li key={u.id}>
                                                        • {locale === 'ar' ? u.name_ar : u.name_en} ({u.objectives.length} objectives)
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Create Curriculum</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Name (English)" required error={errors.name_en}>
                                <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                            </FormField>
                            <FormField label="Name (Arabic)" required error={errors.name_ar}>
                                <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                            </FormField>
                            <FormField label="Code" required error={errors.code}>
                                <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                            </FormField>
                            <FormField label="Stage" required>
                                <select
                                    value={data.educational_stage_id}
                                    onChange={(e) => setData('educational_stage_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {stages.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.name_en}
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
                                            {s.name_en}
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
