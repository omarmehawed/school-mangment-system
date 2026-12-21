import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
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
    const { t, localized, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        branch_id: '',
        head_user_id: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/departments', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: t('school_setup.departments.title'), href: '/school-setup/departments' },
    ]);

    return (
        <>
            <Head title={t('school_setup.departments.title')} />
            <PageHeader
                title={t('school_setup.departments.title')}
                description={t('school_setup.departments.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('school_setup.departments.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('school_setup.departments.list')} ({formatNumber(departments.length)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {departments.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        departments.map((d) => (
                            <div key={d.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{localized(d)}</span>
                                        <Badge variant="outline">{d.code}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {d.branch ? localized(d.branch) : enumLabel('scope', 'school_wide')} · {d.head?.name ?? '—'}
                                    </div>
                                </div>
                                <StatusBadge status={d.status} />
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('school_setup.departments.create')}
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset()}
            >
                <FormField label={t('common.name_en')} required error={errors.name_en}>
                    <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={errors.name_ar}>
                    <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('common.code')} required error={errors.code}>
                    <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                </FormField>
                <FormField label={t('school_setup.branches.branch_scope')}>
                    <select
                        value={data.branch_id}
                        onChange={(e) => setData('branch_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{enumLabel('scope', 'school_wide')}</option>
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {localized(b)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('school_setup.departments.head')}>
                    <select
                        value={data.head_user_id}
                        onChange={(e) => setData('head_user_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{t('common.none')}</option>
                        {users.map((u) => (
                            <option key={u.id} value={u.id}>
                                {u.name}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>
        </>
    );
}
