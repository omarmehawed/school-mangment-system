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

type DeptRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    status: string;
    branch?: { name_en: string; name_ar: string } | null;
    head?: { name: string } | null;
};

type Props = {
    departments: DeptRow[];
    branches: { id: number; name_en: string; name_ar: string }[];
    users: { id: number; name: string; username: string }[];
};

export default function DepartmentsPage({ departments, branches, users }: Props) {
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        branch_id: '',
        head_user_id: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/departments', { onSuccess: () => reset() });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: locale === 'ar' ? 'الإدارات والأقسام' : 'Departments', href: '/school-setup/departments' }]}>
            <Head title={locale === 'ar' ? 'الإدارات والأقسام' : 'Departments'} />
            <PageHeader
                title={locale === 'ar' ? 'الإدارات والأقسام التنظيمية' : 'Organizational Departments'}
                description={locale === 'ar' ? 'دليل الإدارات الإدارية والتنظيمية بالمدرسة' : 'Administrative and organizational school departments directory'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'الأقسام' : 'Departments'} ({departments.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {departments.map((d) => (
                            <div key={d.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{locale === 'ar' ? d.name_ar : d.name_en}</span>
                                        <Badge variant="outline">{d.code}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {d.branch ? (locale === 'ar' ? d.branch.name_ar : d.branch.name_en) : 'School-Wide'} · {d.head?.name ?? 'No head assigned'}
                                    </div>
                                </div>
                                <StatusBadge status={d.status} />
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'إضافة قسم' : 'Create Department'}</CardTitle>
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
                            <FormField label="Branch Scope">
                                <select
                                    value={data.branch_id}
                                    onChange={(e) => setData('branch_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="">School-Wide</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>
                                            {locale === 'ar' ? b.name_ar : b.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Department Head">
                                <select
                                    value={data.head_user_id}
                                    onChange={(e) => setData('head_user_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="">—</option>
                                    {users.map((u) => (
                                        <option key={u.id} value={u.id}>
                                            {u.name}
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
